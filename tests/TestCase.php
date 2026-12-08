<?php

namespace EloquentTraits\Tests;

use EloquentTraits\EloquentTraitsServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Classe de base des tests : application Laravel minimale (Testbench)
 * avec une base SQLite en mémoire.
 */
abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            EloquentTraitsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }
}
