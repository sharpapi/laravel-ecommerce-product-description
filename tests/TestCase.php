<?php

declare(strict_types=1);

namespace SharpAPI\EcommerceProductDescription\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use SharpAPI\EcommerceProductDescription\EcommerceProductDescriptionProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [EcommerceProductDescriptionProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('sharpapi-ecommerce-product-description.api_key', 'test-key');
    }
}
