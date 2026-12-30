<?php
declare(strict_types=1);
namespace ShamCash;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\Client\Factory;
use ShamCash\Contracts\{Gateway,Transport};
use ShamCash\Http\LaravelTransport;
use ShamCash\Security\Jwe;
final class ShamCashServiceProvider extends ServiceProvider {
 public function register(): void {
  $this->mergeConfigFrom(__DIR__.'/../config/shamcash.php','shamcash');
  $this->app->singleton(Jwe::class,fn($app)=>new Jwe((string)$app['config']->get('shamcash.secret_key'),(int)$app['config']->get('shamcash.token_ttl'),(int)$app['config']->get('shamcash.clock_skew')));
  $this->app->singleton(Transport::class,fn($app)=>new LaravelTransport($app->make(Factory::class),$app->make(Jwe::class),(string)$app['config']->get('shamcash.base_url'),(string)$app['config']->get('shamcash.agent_key'),(int)$app['config']->get('shamcash.timeout'),(int)$app['config']->get('shamcash.connect_timeout')));
  $this->app->singleton(Gateway::class,ShamCashClient::class);
  $this->app->alias(Gateway::class,ShamCashClient::class);
 }
 public function boot(): void {
  $this->publishes([__DIR__.'/../config/shamcash.php'=>config_path('shamcash.php')],'shamcash-config');
  if(config('shamcash.webhook_enabled')) $this->loadRoutesFrom(__DIR__.'/../routes/webhook.php');
 }
}
