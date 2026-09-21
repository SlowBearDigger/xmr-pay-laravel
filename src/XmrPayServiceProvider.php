<?php
// Register XMRPay services and configuration in Laravel.

namespace XmrPay\Laravel;

use Illuminate\Support\ServiceProvider;

class XmrPayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/xmr-pay.php', 'xmr-pay');

        $this->app->singleton(XmrPayManager::class, function ($app) {
            return new XmrPayManager($app['config']->get('xmr-pay', []));
        });
        $this->app->alias(XmrPayManager::class, 'xmr-pay');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/xmr-pay.php' => $this->app->configPath('xmr-pay.php'),
            ], 'xmr-pay-config');
        }
    }
}
