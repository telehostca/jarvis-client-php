<?php

namespace TeleHost\Jarvis;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class JarvisServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/jarvis.php', 'jarvis');

        $this->app->singleton(JarvisManager::class, function ($app) {
            return new JarvisManager(
                config('jarvis.metrics', []),
                config('jarvis.alerts', []),
                config('jarvis.custom', [])
            );
        });
    }

    public function boot(): void
    {
        // Publish config so the user can customize
        $this->publishes([
            __DIR__ . '/../config/jarvis.php' => config_path('jarvis.php'),
        ], 'jarvis-config');

        // Auto-register the health endpoint unless disabled
        if (config('jarvis.auto_register_route', true)) {
            $this->registerRoute();
        }
    }

    protected function registerRoute(): void
    {
        $path = config('jarvis.path', '/jarvis/health');
        $middleware = config('jarvis.middleware', []);

        Route::get($path, JarvisHealthController::class . '@__invoke')
            ->middleware(array_merge([JarvisAuth::class], (array) $middleware))
            ->name('jarvis.health');
    }
}
