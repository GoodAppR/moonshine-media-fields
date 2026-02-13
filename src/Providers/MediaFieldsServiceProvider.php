<?php

declare(strict_types=1);

namespace MoonShine\MediaFields\Providers;

use Illuminate\Support\ServiceProvider;
use MoonShine\AssetManager\InlineCss;
use MoonShine\AssetManager\InlineJs;

final class MediaFieldsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\MoonShine\MediaFields\Services\MediaFieldService::class);
        $this->app->singleton(\MoonShine\MediaFields\Services\EditUrlResolver::class);

        $this->mergeConfigFrom(
            __DIR__ . '/../../config/media_fields.php',
            'media_fields'
        );
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'moonshine-media-fields');

        $this->publishes([
            __DIR__ . '/../../config/media_fields.php' => config_path('media_fields.php'),
        ], 'moonshine-media-fields-config');

        $this->app->booted(function (): void {
            if (function_exists('moonshineAssets')) {
                $cssPath = __DIR__ . '/../../resources/css/media-fields.css';
                if (is_file($cssPath)) {
                    moonshineAssets()->prepend(
                        InlineCss::make(file_get_contents($cssPath))
                    );
                }
                $scriptPath = __DIR__ . '/../../resources/js/media-fields.js';
                if (is_file($scriptPath)) {
                    moonshineAssets()->prepend(
                        InlineJs::make(file_get_contents($scriptPath))
                    );
                }
            }
        });
    }
}
