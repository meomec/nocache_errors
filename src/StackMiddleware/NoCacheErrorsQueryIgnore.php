<?php

namespace Drupal\nocache_errors\StackMiddleware;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Config\ConfigFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Psr\Log\LoggerInterface;

/**
 * Middleware pour ignorer des paramètres de requête dans la clé de cache.
 */
class NoCacheErrorsQueryIgnore implements HttpKernelInterface {

  protected HttpKernelInterface $httpKernel;
  protected ConfigFactoryInterface $configFactory;
  protected RequestStack $requestStack;
  protected LoggerInterface $logger;

  /**
   * Constructeur tolérant — accepte les services dans n'importe quel ordre
   * et les résout par type. Fallback sur les services globaux si nécessaire.
   */
  public function __construct(...$args) {
    foreach ($args as $arg) {
      if ($arg instanceof HttpKernelInterface && empty($this->httpKernel)) {
        $this->httpKernel = $arg;
        continue;
      }
      if ($arg instanceof ConfigFactoryInterface && empty($this->configFactory)) {
        $this->configFactory = $arg;
        continue;
      }
      if ($arg instanceof RequestStack && empty($this->requestStack)) {
        $this->requestStack = $arg;
        continue;
      }
      if ($arg instanceof LoggerInterface && empty($this->logger)) {
        $this->logger = $arg;
        continue;
      }
    }

    // Fallbacks si DI n'a pas fourni tous les services.
    if (empty($this->httpKernel)) {
      $this->httpKernel = \Drupal::service('http_kernel.basic') ?? \Drupal::service('http_kernel');
    }
    if (empty($this->configFactory)) {
      $this->configFactory = \Drupal::service('config.factory');
    }
    if (empty($this->requestStack)) {
      $this->requestStack = \Drupal::service('request_stack');
    }
    if (empty($this->logger)) {
      $this->logger = \Drupal::logger('nocache_errors');
    }
  }

  /**
   * {@inheritdoc}
   */
  public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = TRUE): Response {
    $config = $this->configFactory->get('nocache_errors.settings');
    $query_ignore = $config->get('query_ignore') ?? [];
    $enabled = !empty($query_ignore['enabled']);
    $params_list = array_filter(array_map('trim', explode("\n", $query_ignore['parameters'] ?? '')));

    if ($enabled && !empty($params_list)) {
      $query = $request->query->all();
      $modified = FALSE;
      $removed_params_names = [];
      foreach ($params_list as $p) {
        if ($p !== '' && array_key_exists($p, $query)) {
          unset($query[$p]);
          $removed_params_names[] = $p;
          $modified = TRUE;
        }
      }

      if ($modified) {
        // Duplicate request but keep original query parameters for page processing.
        $newRequest = $request->duplicate();

        // Build the cleaned query (used only for REQUEST_URI / QUERY_STRING).
        $cleanedQuery = $request->query->all();
        foreach ($params_list as $p) {
          if (array_key_exists($p, $cleanedQuery)) {
            unset($cleanedQuery[$p]);
          }
        }
        $query_string = !empty($cleanedQuery) ? UrlHelper::buildQuery($cleanedQuery) : '';

        // Construct new REQUEST_URI and set essential server vars for routing.
        $path = $request->getPathInfo();
        $newUriPath = $path . ($query_string !== '' ? '?' . $query_string : '');
        $base = $request->getBaseUrl();

        $server = $newRequest->server->all();
        $server['REQUEST_URI'] = $base . $newUriPath;
        $server['QUERY_STRING'] = $query_string;
        $server['PATH_INFO'] = $request->getPathInfo();
        if ($request->server->has('SCRIPT_NAME')) {
          $server['SCRIPT_NAME'] = $request->server->get('SCRIPT_NAME');
        }
        if ($request->server->has('PHP_SELF')) {
          $server['PHP_SELF'] = $request->server->get('PHP_SELF');
        }
        if ($request->server->has('HTTP_HOST')) {
          $server['HTTP_HOST'] = $request->server->get('HTTP_HOST');
        }
        if ($request->server->has('SERVER_NAME')) {
          $server['SERVER_NAME'] = $request->server->get('SERVER_NAME');
        }
        if ($request->server->has('SERVER_PORT')) {
          $server['SERVER_PORT'] = $request->server->get('SERVER_PORT');
        }
        if ($request->server->has('HTTPS')) {
          $server['HTTPS'] = $request->server->get('HTTPS');
        }

        $newRequest->server->replace($server);
        // Preserve headers.
        $newRequest->headers->replace($request->headers->all());

        // Isolate client IP for logging and potential future use (e.g., banning).
        $client_ip = $request->getClientIp() ?? '';
        $referrer = $request->headers->get('Referer') ?? '';

        // Log once as notice.
        $this->logger->warning("[BAD QUERY PARAM] URI modified for cache key — removed parameters: @removed_params\n@before -> @after\nIP: @ip\nReferrer: @referrer", [
          '@before' => $request->getRequestUri(),
          '@after' => $newRequest->getRequestUri(),
          '@removed_params' => implode(', ', $removed_params_names),
          '@ip' => $client_ip,
          'ip' => $client_ip,
          '@referrer' => $referrer,
          'referrer' => $referrer
        ]);

        // Call the next kernel with the cloned request so page_cache builds CID from the cleaned URI.
        return $this->httpKernel->handle($newRequest, $type, $catch);
      }
    }

    return $this->httpKernel->handle($request, $type, $catch);
  }
}
