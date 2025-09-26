<?php

namespace Drupal\nocache_errors\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

class NoCacheErrorsSubscriber implements EventSubscriberInterface {

  protected KillSwitch $killSwitch;
  protected ImmutableConfig $config;
  protected array $blockedRobots;

  public function __construct(KillSwitch $killSwitch, ConfigFactoryInterface $configFactory) {
    $this->killSwitch = $killSwitch;
    $this->config = $configFactory->get('nocache_errors.settings');
    $this->blockedRobots = array_map('trim', explode("\n", $this->config->get('blocked_robots') ?? ''));
  }

  public static function getSubscribedEvents(): array {
    return [
      KernelEvents::REQUEST => ['onKernelRequest', 100],
      KernelEvents::EXCEPTION => ['onKernelException'],
    ];
  }

  public function onKernelRequest(RequestEvent $event): void {
    // Return early if the feature is disabled.
    if (!($this->config->get('robot_blocking_enabled') ?? TRUE)) {
      return;
    }

    // Only act on main requests.
    if (!$event->isMainRequest()) {
      return;
    }

    // Don't process if the list is empty.
    if (empty($this->blockedRobots) || (count($this->blockedRobots) === 1 && empty($this->blockedRobots[0]))) {
      return;
    }

    $request = $event->getRequest();
    $userAgent = $request->headers->get('User-Agent') ?? '';
    foreach ($this->blockedRobots as $robot) {
      if ($robot && str_contains($userAgent, $robot)) {
        \Drupal::logger('nocache_errors')->warning(
          'Blocked access for user agent: @user_agent on @path',
          [
            '@user_agent' => $userAgent,
            '@path' => $request->getPathInfo(),
          ]
        );

        $response = new Response('Access denied for this robot.', 403);
        $event->setResponse($response);
        return;
      }
    }
  }

  public function onKernelException(ExceptionEvent $event): void {
    // Return early if the feature is disabled.
    if (!($this->config->get('error_nocache_enabled') ?? TRUE)) {
      return;
    }

    $exception = $event->getThrowable();
    $statusCode = 0;

    if ($exception instanceof HttpExceptionInterface) {
      $statusCode = $exception->getStatusCode();
    }
    else {
      // Any other uncaught exception is a 500.
      $statusCode = 500;
    }

    if ($statusCode >= 400 && $statusCode < 600) {
      $this->killSwitch->trigger();

      \Drupal::logger('nocache_errors')->warning(
        'Disabled caching for HTTP response @status on @path',
        [
          '@status' => $statusCode,
          '@path' => \Drupal::request()->getPathInfo(),
        ]
      );
    }
  }

}
