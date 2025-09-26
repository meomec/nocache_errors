<?php

namespace Drupal\nocache_errors\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Render\RendererInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpFoundation\Response;

class NocacheErrorsExceptionSubscriber implements EventSubscriberInterface {

  protected $renderer;
  protected $configFactory;

  public function __construct(RendererInterface $renderer, ConfigFactoryInterface $config_factory) {
    $this->renderer = $renderer;
    $this->configFactory = $config_factory;
  }

  public static function getSubscribedEvents() {
    return [
      KernelEvents::EXCEPTION => ['onException', 50],
    ];
  }

  public function onException(ExceptionEvent $event) {
    $exception = $event->getThrowable();
    $status_code = Response::HTTP_INTERNAL_SERVER_ERROR;

    if (method_exists($exception, 'getStatusCode')) {
      $status_code = $exception->getStatusCode();
    }

    // Ne gérer que les erreurs 4xx et 5xx
    if ($status_code < 400) {
      return;
    }

    $config = $this->configFactory->get('nocache_errors.settings');

    $build = [
      '#theme' => 'html__error_page',
      '#status_code' => $status_code,
      '#message' => $config->get("errors.{$status_code}.message") ?: $exception->getMessage(),
      '#head_title' => $config->get("errors.{$status_code}.title") ?: t('Error @code', ['@code' => $status_code]),
      '#logo_path' => $config->get('logo_path') ?: theme_get_setting('logo.path'),
      '#background_color' => $config->get('colors.background_color') ?: '#ffd1ca',
      '#text_color' => $config->get('colors.text_color') ?: '#e3ffb8',
      '#link_color' => $config->get('colors.link_color') ?: '#733388',
      '#title_shadow_color' => $config->get('colors.title_shadow_color') ?: '#d8afe1',
      '#cache' => ['max-age' => 0],
    ];

    $response = new Response();
    $response->setContent($this->renderer->render($build));
    $response->setStatusCode($status_code);

    if ($config->get('error_nocache_enabled')) {
      $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
      $response->headers->set('Pragma', 'no-cache');
      $response->headers->set('Expires', '0');
    }

    $event->setResponse($response);
  }
}
