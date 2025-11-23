<?php
namespace Tigusigalpa\YandexID;

use Illuminate\Support\ServiceProvider;

class YandexIdServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/yandexid.php', 'yandexid');
        $this->app->singleton(YandexIdClient::class, function ($app) {
            $config = $app['config']->get('yandexid', []);
            
            // Try to get Laravel logger, fallback to NullLogger for compatibility
            try {
                $logger = $app->make('log');
            } catch (\Exception $e) {
                $logger = new \Psr\Log\NullLogger();
            }
            
            return new YandexIdClient(
                $config['client_id'] ?? '',
                $config['client_secret'] ?? '',
                $config['redirect_uri'] ?? null,
                $config['scope'] ?? '',
                (bool)($config['force_confirm'] ?? false),
                $config['auth_base'] ?? 'https://oauth.yandex.ru',
                $config['user_info_endpoint'] ?? 'https://login.yandex.ru/info',
                $config['user_info_auth'] ?? 'OAuth',
                null,
                $logger
            );
        });
        $this->app->alias(YandexIdClient::class, 'yandexid');
    }

    public function boot()
    {
        $this->publishes([
            __DIR__.'/../config/yandexid.php' => $this->app->configPath('yandexid.php'),
        ], 'yandexid-config');
    }
}