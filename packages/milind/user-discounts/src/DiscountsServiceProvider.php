<?php

namespace Milind\Discounts;

use Illuminate\Support\ServiceProvider;
use Milind\Discounts\Services\DiscountService;

class DiscountsServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/discounts.php', 'discounts');

        $this->app->singleton(DiscountService::class, function ($app) {
            return new DiscountService($app['config']['discounts']);
        });

        $this->app->alias(DiscountService::class, 'discounts.service');
    }

    public function boot()
    {
        $this->publishes([
            __DIR__ . '/../config/discounts.php' => config_path('discounts.php'),
        ], 'config');

        $this->publishes([
            __DIR__ . '/../database/migrations/' => database_path('migrations'),
        ], 'migrations');

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }
}
