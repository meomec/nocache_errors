<?php

namespace Drupal\nocache_errors\EventSubscriber;

use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Drupal\Core\Config\ConfigFactoryInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpFoundation\Response;

class NoCacheErrorsSubscriber implements EventSubscriberInterface {

  protected KillSwitch $killSwitch;
  protected ConfigFactoryInterface $configFactory;

  public function __construct(KillSwitch $killSwitch, ConfigFactoryInterface $configFactory) {
    $this->killSwitch = $killSwitch;
    $this->configFactory = $configFactory;
  }

  public static function getSubscribedEvents(): array {
    return [
      'kernel.response' => 'onResponse',
    ];
  }

  public function onResponse(ResponseEvent $event): void {
    $response = $event->getResponse() ?? new Response();

    // Bloquer les robots indésirables.
    $config = $this->configFactory->get('nocache_errors.settings');
    $blocked_robots = array_map('trim', explode("\n", $config->get('blocked_robots') ?? ''));

    $userAgent = \Drupal::request()->headers->get('User-Agent') ?? '';
    foreach ($blocked_robots as $robot) {
      if ($robot && str_contains($userAgent, $robot)) {
        // Log l'accès bloqué.
        \Drupal::logger('nocache_errors')->warning(
          'Blocked access for user agent: @user_agent on @path',
          [
            '@user_agent' => $userAgent,
            '@path' => \Drupal::request()->getPathInfo(),
          ]
        );

        // Bloquer la mise en cache et renvoyer 403.
        $this->killSwitch->trigger();
        $response->setStatusCode(403);
        $response->setContent('Access denied for this robot.');
        $event->setResponse($response);
        return;
      }
    }

    // Désactiver le cache pour toutes les réponses 4xx et 5xx.
    $status = $response->getStatusCode();
    if ($status >= 400 && $status < 600) {
      $this->killSwitch->trigger();
      $response->headers->set('X-Drupal-NoCache', '1');

      \Drupal::logger('nocache_errors')->warning(
        'Disabled caching for HTTP response @status on @path',
        [
          '@status' => $status,
          '@path' => \Drupal::request()->getPathInfo(),
        ]
      );
    }

    $event->setResponse($response);
  }

}
