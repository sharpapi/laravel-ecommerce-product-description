<?php

declare(strict_types=1);

namespace SharpAPI\EcommerceProductDescription;

use Illuminate\Support\ServiceProvider;

/**
 * @api
 */
class EcommerceProductDescriptionProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/sharpapi-ecommerce-product-description.php' => config_path('sharpapi-ecommerce-product-description.php'),
            ], 'sharpapi-ecommerce-product-description');
        }
    }

    /**
     * Register the application services.
     */
    public function register(): void
    {
        // Merge the package configuration with the app configuration.
        $this->mergeConfigFrom(
            __DIR__.'/../config/sharpapi-ecommerce-product-description.php', 'sharpapi-ecommerce-product-description'
        );
    }
}
