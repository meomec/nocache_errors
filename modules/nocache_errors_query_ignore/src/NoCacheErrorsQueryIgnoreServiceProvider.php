<?php

namespace Drupal\nocache_errors_query_ignore;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\nocache_errors_query_ignore\StackMiddleware\NoCacheErrorsQueryIgnore;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Modifies the services.
 */
class NoCacheErrorsQueryIgnoreServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container) {
    if ($container->hasDefinition('http_middleware.page_cache')) {
      $definition = $container->getDefinition('http_middleware.page_cache');
      $definition->setClass(NoCacheErrorsQueryIgnore::class)
        ->addArgument(new Reference('config.factory'));
    }
  }

}
