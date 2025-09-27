<?php

namespace OwusuWilson\LaravelDuplicator;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class DuplicatorServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/duplicator.php', 'duplicator'
        );

        $this->app->singleton('laravel-duplicator', function ($app) {
            return new DuplicatorManager();
        });
    }

    public function boot()
    {
        // Publish config
        $this->publishes([
            __DIR__.'/../config/duplicator.php' => config_path('duplicator.php'),
        ], 'duplicator-config');

        // Load routes
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'duplicator');

        // Publish views
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/duplicator'),
        ], 'duplicator-views');

        // Publish assets
        $this->publishes([
            __DIR__.'/../public' => public_path('vendor/duplicator'),
        ], 'duplicator-assets');

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                Console\Commands\DuplicateCommand::class,
            ]);
        }
    }
}