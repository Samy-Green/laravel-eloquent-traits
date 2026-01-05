<?php

namespace Vendor\EloquentTraits\Tests;

use Intervention\Image\Laravel\ServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Vendor\EloquentTraits\EloquentTraitsServiceProvider;

/**
 * Classe de base pour les tests du package.
 * Elle permet d'initialiser une application Laravel minimale
 * via Orchestra Testbench.
 */
abstract class TestCase extends Orchestra
{
  /**
   * Enregistre les Service Providers du package.
   *
   * @param \Illuminate\Foundation\Application $app
   * @return array
   */
  protected function getPackageProviders($app): array
  {
    return [
      EloquentTraitsServiceProvider::class,
      ServiceProvider::class,
    ];
  }

  /**
   * Configuration spécifique à l'environnement de test.
   *
   * @param \Illuminate\Foundation\Application $app
   * @return void
   */
  protected function defineEnvironment($app): void
  {
    // Utilisation d'une base SQLite en mémoire pour les tests
    $app['config']->set('database.default', 'testing');

    $app['config']->set('database.connections.testing', [
      'driver' => 'sqlite',
      'database' => ':memory:',
      'prefix' => '',
    ]);
  }
}
