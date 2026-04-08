<?php

namespace Drupal\nocache_errors\EventSubscriber;

use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\nocache_errors\IpBlockingService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class NoCacheErrorsSubscriber implements EventSubscriberInterface {

  protected KillSwitch $killSwitch;
  protected ConfigFactoryInterface $configFactory;
  protected RendererInterface $renderer;
  protected CacheBackendInterface $cache;
  protected IpBlockingService $ipBlockingService;
  protected array $blockedRobots = [];
  protected array $noCacheUrlPatterns = [];

  public function __construct(
    KillSwitch $killSwitch,
    ConfigFactoryInterface $configFactory,
    RendererInterface $renderer,
    CacheBackendInterface $cache,
    IpBlockingService $ipBlockingService
  ) {
    $this->killSwitch = $killSwitch;
    $this->configFactory = $configFactory;
    $this->renderer = $renderer;
    $this->cache = $cache;
    $this->ipBlockingService = $ipBlockingService;
  }

  public static function getSubscribedEvents(): array {
    return [
      KernelEvents::EXCEPTION => ['onException', 50],
      KernelEvents::REQUEST => ['onRequest', 50],  // Added REQUEST event
    ];
  }

  public static function getDefaultErrorData(): array {
    return [
      401 => [
        'title' => t('Unauthorized access'),
        'message' => t('You are not authorized to access this resource. Please log in or check your credentials.'),
        'log_message' => t('[401] Unauthorized access to: @url'),
      ],
      403 => [
        'title' => t('Access denied'),
        'message' => t('You do not have permission to access this page.'),
        'log_message' => t('[403] Access denied to: @url'),
      ],
      404 => [
        'title' => t('Page not found'),
        'message' => t('The page you are looking for does not exist or has been moved.'),
        'log_message' => t('[404] Unknown URL: @url'),
      ],
      500 => [
        'title' => t('Internal server error'),
        'message' => t('An unexpected error occurred on the server. Please try again later.'),
        'log_message' => t('[500] Server error on: @url - @message'),
      ],
      503 => [
        'title' => t('Service unavailable'),
        'message' => t('The service is temporarily unavailable due to maintenance or overload. Please try again in a few moments.'),
        'log_message' => t('[503] Service unavailable for: @url'),
      ],
      'bot' => [
        'title' => t('Access denied'),
        'message' => t('Unauthorized robot.'),
        'log_message' => t('[BOT] Robot blocked (@bot) on: @url (@ip)'),
      ],
    ];
  }

  public function onException(ExceptionEvent $event): void {
    $config = $this->configFactory->get('nocache_errors.settings');
    if (!$config->get('error_nocache_enabled')) {
      return;
    }

    $exception = $event->getThrowable();
    $statusCode = $this->getStatusCode($exception);

    // Only handle 4xx and 5xx errors
    if ($statusCode < 400) {
      return;
    }

    $config = $this->configFactory->get('nocache_errors.settings');
    $uri = $event->getRequest()->getRequestUri();

    // Log the error
    $this->logError($statusCode, $uri, $exception);

    // Prepare the response
    $response = $this->buildErrorResponse($statusCode, $config, $exception, $event->getRequest(), FALSE);

    $event->setResponse($response);
  }

  protected function getStatusCode(\Throwable $exception): int {
    if ($exception instanceof NotFoundHttpException) {
      return 404;
    }

    return method_exists($exception, 'getStatusCode')
      ? $exception->getStatusCode()
      : 500;
  }

  protected function buildErrorResponse(int $statusCode, $config, \Throwable $exception, $request, bool $isBot = FALSE): Response {
    $default_error_data = self::getDefaultErrorData();
    $font = $config->get('font');

    $messageKey = $isBot ? 'bot' : $statusCode;

    $build = [
      '#theme' => 'nocache_errors_error_page',
      '#status_code' => $statusCode,
      '#message' => $config->get("errors.{$statusCode}.message")
        ?: ($default_error_data[$statusCode]['message'] ?? $exception->getMessage()),
      '#head_title' => $config->get("errors.{$statusCode}.title")
        ?: ($default_error_data[$statusCode]['title'] ?? 'Error ' . $statusCode),
      '#logo_path' => $config->get('logo.path') ?: theme_get_setting('logo.url'),
      '#logo_size' => $config->get('logo.size'),
      '#background_color' => $config->get('colors.background_color') ?: '#ffd1ca',
      '#title_color' => $config->get('colors.title_color') ?: '#e3ffb8',
      '#text_color' => $config->get('colors.text_color') ?: '#733388',
      '#title_shadow_color' => $config->get('colors.title_shadow_color') ?: '#d8afe1',
      '#link_color' => $config->get('colors.link_color') ?: '#733388',
      '#font_name' => $font['font_name'] ?? NULL,
      '#google_fonts_url' => $font['google_fonts_url'] ?? NULL,
      '#cache' => [
        'max-age' => 0,
        'contexts' => ['url.path'],
        'tags' => ['nocache_errors:' . $statusCode],
      ],
    ];

    $build['#page'] = [];

    $response = new Response(
        $this->renderer->renderRoot($build),
        $statusCode
    );

    // Ajouter les en-têtes anti-cache
    $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
    $response->headers->set('Pragma', 'no-cache');
    $response->headers->set('Expires', '0');

    return $response;
  }

  protected function logError(int $statusCode, string $uri, \Throwable $exception): void {
    $default_error_data = self::getDefaultErrorData();

    // Logging the error
    $log_context = ['@url' => $uri];
    if ($statusCode === 500) {
      $log_context['@message'] = (string) $exception->getMessage();
    }

    $log_level = ($statusCode === 500) ? 'error' : 'warning';
    $log_message = $default_error_data[$statusCode]['log_message'] ?? t('Error @code on: @url');
    \Drupal::logger('nocache_errors')->{$log_level}($log_message, $log_context);
  }

  protected function getBlockedRobots(): array {
    // Check if we already have the list in memory
    if (!empty($this->blockedRobots)) {
      return $this->blockedRobots;
    }

    $cacheId = 'nocache_errors.blocked_robots';

    // Try to get from cache
    if ($cache = $this->cache->get($cacheId)) {
      $this->blockedRobots = $cache->data;
      return $this->blockedRobots;
    }

    // Build the list from config
    $config = $this->configFactory->get('nocache_errors.settings');
    $robots = explode("\n", $config->get('blocked_robots') ?? '');

    // Optimiser le nettoyage de la liste
    $this->blockedRobots = array_values(array_filter(array_map('trim', $robots)));

    // Save to cache with tags for automatic invalidation
    $this->cache->set($cacheId, $this->blockedRobots, CacheBackendInterface::CACHE_PERMANENT, ['config:nocache_errors.settings']);

    return $this->blockedRobots;
  }

  protected function getNoCacheUrlPatterns(): array {
    if (!empty($this->noCacheUrlPatterns)) {
      return $this->noCacheUrlPatterns;
    }

    $cacheId = 'nocache_errors.nocache_url_patterns';

    if ($cache = $this->cache->get($cacheId)) {
      $this->noCacheUrlPatterns = $cache->data;
      return $this->noCacheUrlPatterns;
    }

    $config = $this->configFactory->get('nocache_errors.settings');
    $patterns = explode("\n", $config->get('nocache_url_patterns') ?? '');

    $this->noCacheUrlPatterns = array_values(array_filter(array_map('trim', $patterns)));

    $this->cache->set($cacheId, $this->noCacheUrlPatterns, CacheBackendInterface::CACHE_PERMANENT, ['config:nocache_errors.settings']);

    return $this->noCacheUrlPatterns;
  }

  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }

    $request = $event->getRequest();
    $uri = $request->getRequestUri();
    $clientIp = $request->getClientIp();
    $config = $this->configFactory->get('nocache_errors.settings');

    // Check for IP blocking first (before robots check)
    if ($config->get('ip_blocking_enabled') && !empty($clientIp)) {
      if ($this->ipBlockingService->isIpBlocked($clientIp)) {
        $default_error_data = self::getDefaultErrorData();
        $log_message = t('[IP_BLOCKED] IP blocked on: @url (@ip)');
        \Drupal::logger('nocache_errors')->warning($log_message, [
          '@url' => $uri,
          '@ip' => $clientIp,
        ]);

        $response = $this->buildErrorResponse(
          403,
          $config,
          new \Exception('IP blocked: ' . $clientIp),
          $request,
          TRUE
        );
        $event->setResponse($response);
        return;
      }
    }

    // Check for URL patterns to never cache.
    foreach ($this->getNoCacheUrlPatterns() as $pattern) {
      if (empty($pattern)) {
        continue; // Skip empty patterns.
      }
      try {
        if (preg_match('#' . $pattern . '#', $uri)) {
          $this->killSwitch->trigger();
          \Drupal::logger('nocache_errors')->info(t('Caching disabled for URL matching pattern: @pattern (URL: @url)'), ['@pattern' => $pattern, '@url' => $uri]);
        }
      } catch (\Throwable $e) {
        \Drupal::logger('nocache_errors')->error(t('Regex processing failed for pattern "@pattern" on URL "@url": @message'), ['@pattern' => $pattern, '@url' => $uri, '@message' => $e->getMessage()]);
      }
    }

    // Sortir immédiatement si le blocage des robots n'est pas activé
    if (!$config->get('robot_blocking_enabled')) {
        return;
    }

    $userAgent = $event->getRequest()->headers->get('User-Agent');
    if (empty($userAgent)) {
        return;
    }

    // Utiliser getBlockedRobots() au lieu de parser la config à chaque fois
    foreach ($this->getBlockedRobots() as $robot) {
        if (strpos($userAgent, $robot) !== false) {
            $default_error_data = self::getDefaultErrorData();
            $log_message = $default_error_data['bot']['log_message'];
            \Drupal::logger('nocache_errors')->warning($log_message, [
                '@bot' => $userAgent,
                '@url' => $uri,
                '@ip' => $request->getClientIp(),
            ]);

            $response = $this->buildErrorResponse(
                403,
                $config,
                new \Exception('Robot blocked: ' . $userAgent),
                $event->getRequest(),
                TRUE
            );
            $event->setResponse($response);
            break;
        }
    }
  }

}
