<?php

namespace EloquentTraits;

use Illuminate\Support\ServiceProvider;

class EloquentTraitsServiceProvider extends ServiceProvider
{
    /**
     * Fusionne la configuration par défaut du paquet.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/eloquent-traits.php', 'eloquent-traits');
    }

    /**
     * Rend la configuration publiable :
     * php artisan vendor:publish --tag=eloquent-traits-config
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/eloquent-traits.php' => $this->app->configPath('eloquent-traits.php'),
            ], 'eloquent-traits-config');
        }
    }
}
