<?php

namespace GungCahyadiPP\FileService\Providers;

use Illuminate\Support\ServiceProvider;
use GungCahyadiPP\FileService\FileService;

class FileServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/file-service.php', 'file-service');

        $this->app->singleton('file-service', function ($app) {
            $defaultDisk = config('file-service.default_disk') ?? config('filesystems.default');
            return new FileService($defaultDisk);
        });

        $this->app->alias('file-service', FileService::class);
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/file-service.php' => config_path('file-service.php'),
            ], 'file-service-config');
        }
    }
}