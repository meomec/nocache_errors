<?php

namespace Drupal\nocache_errors\EventSubscriber;

use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Cache\CacheBackendInterface;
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
  protected array $blockedRobots = [];

  public function __construct(
    KillSwitch $killSwitch,
    ConfigFactoryInterface $configFactory,
    RendererInterface $renderer,
    CacheBackendInterface $cache
  ) {
    $this->killSwitch = $killSwitch;
    $this->configFactory = $configFactory;
    $this->renderer = $renderer;
    $this->cache = $cache;
  }

  public static function getSubscribedEvents(): array {
    return [
      KernelEvents::EXCEPTION => ['onException', 50],
      KernelEvents::REQUEST => ['onRequest', 50],  // Ajout de l'événement REQUEST
    ];
  }

  public function onException(ExceptionEvent $event): void {
    $exception = $event->getThrowable();
    $statusCode = $this->getStatusCode($exception);

    // Ne traiter que les erreurs 4xx et 5xx
    if ($statusCode < 400) {
      return;
    }

    $config = $this->configFactory->get('nocache_errors.settings');
    $uri = $event->getRequest()->getRequestUri();

    // Logger l'erreur
    $this->logError($statusCode, $uri, $exception);

    // Préparer la réponse
    $response = $this->buildErrorResponse($statusCode, $config, $exception);

    // Désactiver le cache si configuré
    if ($config->get('error_nocache_enabled')) {
      $this->killSwitch->trigger();
    }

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

  protected function buildErrorResponse(int $statusCode, $config, \Throwable $exception): Response {
    $default_error_data = $this->getDefaultErrorData();

    $build = [
      '#theme' => 'html__error_page',
      '#status_code' => $statusCode,
      '#message' => $config->get("errors.{$statusCode}.message")
        ?: ($default_error_data[$statusCode]['message'] ?? $exception->getMessage()),
      '#head_title' => $config->get("errors.{$statusCode}.title")
        ?: ($default_error_data[$statusCode]['title'] ?? 'Error ' . $statusCode),
      '#logo_path' => $config->get('logo_path') ?: theme_get_setting('logo.url'),
      '#background_color' => $config->get('colors.background_color') ?: '#ffd1ca',
      '#text_color' => $config->get('colors.text_color') ?: '#e3ffb8',
      '#link_color' => $config->get('colors.link_color') ?: '#733388',
      '#title_shadow_color' => $config->get('colors.title_shadow_color') ?: '#d8afe1',
      '#google_fonts_url' => $config->get('google_fonts_url') ?: 'https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap',
      '#cache' => ['max-age' => 0],
    ];

    $response = new Response();
    $response->setContent($this->renderer->renderRoot($build));
    $response->setStatusCode($statusCode);

    return $response;
  }

  protected function getDefaultErrorData(): array {
    return [
      401 => [
        'title' => t('Accès non autorisé'),
        'message' => t('Vous n\'êtes pas autorisé à accéder à cette ressource. Veuillez vous connecter ou vérifier vos identifiants.'),
        'log_message' => '[401] Accès non autorisé à : @url',
      ],
      403 => [
        'title' => t('Accès refusé'),
        'message' => t('Vous n\'avez pas la permission d\'accéder à cette page.'),
        'log_message' => '[403] Accès refusé à : @url',
      ],
      404 => [
        'title' => t('Page introuvable'),
        'message' => t('La page que vous recherchez n\'existe pas ou a été déplacée.'),
        'log_message' => '[404] URL inconnue : @url',
      ],
      500 => [
        'title' => t('Erreur interne du serveur'),
        'message' => t('Une erreur inattendue est survenue sur le serveur. Veuillez réessayer plus tard.'),
        'log_message' => '[500] Erreur serveur sur : @url - @message',
      ],
      503 => [
        'title' => t('Service indisponible'),
        'message' => t('Le service est temporairement indisponible en raison d\'une maintenance ou d\'une surcharge. Veuillez réessayer dans quelques instants.'),
        'log_message' => '[503] Service indisponible pour : @url',
      ],
      'bot' => [
        'title' => t('Accès refusé'),
        'message' => t('Robot non autorisé.'),
        'log_message' => '[BOT] Robot bloqué (@bot) sur : @url (@ip)',
      ],
    ];
  }

  protected function logError(int $statusCode, string $uri, \Throwable $exception): void {
    $default_error_data = $this->getDefaultErrorData();

    // Logging de l'erreur
    $log_context = ['@url' => $uri];
    if ($statusCode === 500) {
      $log_context['@message'] = $exception->getMessage();
    }

    $log_level = ($statusCode === 500) ? 'error' : 'warning';
    $log_message = $default_error_data[$statusCode]['log_message'] ?? 'Erreur @code sur : @url';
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

  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }

    $config = $this->configFactory->get('nocache_errors.settings');
    if (!$config->get('robot_blocking_enabled')) {
      return;
    }

    $userAgent = $event->getRequest()->headers->get('User-Agent');
    if (empty($userAgent)) {
      return;
    }

    foreach ($this->getBlockedRobots() as $robot) {
      if (preg_match('/' . preg_quote($robot, '/') . '/i', $userAgent)) {
        // On désactive TOUJOURS le cache pour les robots
        $this->killSwitch->trigger();

        // On log avec un format unifié
        $uri = $event->getRequest()->getRequestUri();
        $ip = $event->getRequest()->getClientIp();

        \Drupal::logger('nocache_errors')->warning('[BOT] Robot bloqué : @bot sur @url (@ip)', [
          '@bot' => $userAgent,
          '@url' => $uri,
          '@ip' => $ip,
        ]);

        // On utilise notre template d'erreur personnalisé
        $response = $this->buildErrorResponse(
          403,
          $config,
          new \Exception('Robot bloqué : ' . $userAgent)
        );

        // On ajoute les en-têtes anti-cache
        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        $event->setResponse($response);
        return;
      }
    }
  }

}
