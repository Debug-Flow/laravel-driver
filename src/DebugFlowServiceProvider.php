<?php

namespace DebugFlow;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use DebugFlow\Client\DebugFlowClient;
use DebugFlow\Mail\MailCapture;
use DebugFlow\Log\DebugFlowLogHandler;
use DebugFlow\Events\EventCapture;
use DebugFlow\Cache\CacheCapture;
use DebugFlow\Jobs\JobCapture;
use DebugFlow\Database\SlowQueryDetector;
use DebugFlow\Context\ContextManager;

class DebugFlowServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/debugflow.php',
            'debugflow'
        );

        $this->app->singleton(DebugFlowClient::class, function ($app) {
            return new DebugFlowClient([
                'enabled' => config('debugflow.enabled'),
                'host' => config('debugflow.host'),
                'port' => config('debugflow.port'),
                'timeout' => config('debugflow.timeout'),
                'log_failures' => config('debugflow.log_failures'),
            ]);
        });

        $this->app->alias(DebugFlowClient::class, 'debugflow');

        $this->app->singleton(ContextManager::class, function ($app) {
            return new ContextManager($app->make(DebugFlowClient::class));
        });

        $this->app->singleton(MailCapture::class, function ($app) {
            return new MailCapture($app->make(DebugFlowClient::class));
        });

        $this->app->singleton(EventCapture::class, function ($app) {
            return new EventCapture($app->make(DebugFlowClient::class));
        });

        $this->app->singleton(CacheCapture::class, function ($app) {
            return new CacheCapture($app->make(DebugFlowClient::class));
        });

        $this->app->singleton(JobCapture::class, function ($app) {
            return new JobCapture($app->make(DebugFlowClient::class));
        });

        $this->app->singleton(SlowQueryDetector::class, function ($app) {
            return new SlowQueryDetector(
                $app->make(DebugFlowClient::class),
                config('debugflow.slow_query_threshold', 100)
            );
        });
    }

    public function boot()
    {
        $this->publishes([
            __DIR__ . '/../config/debugflow.php' => config_path('debugflow.php'),
        ], 'debugflow-config');

        if (!config('debugflow.enabled')) {
            return;
        }

        if (config('debugflow.auto_capture.queries')) {
            $this->registerQueryListener();
        }

        if (config('debugflow.auto_capture.slow_queries')) {
            $this->registerSlowQueryDetector();
        }

        if (config('debugflow.auto_capture.exceptions')) {
            $this->registerExceptionHandler();
        }

        if (config('debugflow.auto_capture.mail')) {
            $this->registerMailCapture();
        }

        if (config('debugflow.auto_capture.logs')) {
            $this->registerLogHandler();
        }

        if (config('debugflow.auto_capture.events')) {
            $this->registerEventCapture();
        }

        if (config('debugflow.auto_capture.cache')) {
            $this->registerCacheCapture();
        }

        if (config('debugflow.auto_capture.jobs')) {
            $this->registerJobCapture();
        }
    }

    protected function registerQueryListener()
    {
        DB::listen(function ($query) {
            app(DebugFlowClient::class)->query(
                $query->sql,
                $query->bindings,
                $query->time
            );
        });
    }

    protected function registerSlowQueryDetector()
    {
        DB::listen(function ($query) {
            app(SlowQueryDetector::class)->handle($query);
        });
    }

    protected function registerExceptionHandler()
    {
        $this->app->make('Illuminate\Contracts\Debug\ExceptionHandler')
            ->reportable(function (\Throwable $e) {
                app(DebugFlowClient::class)->exception($e);
            });
    }

    protected function registerMailCapture()
    {
        Event::listen(
            \Illuminate\Mail\Events\MessageSending::class,
            [MailCapture::class, 'handleSending']
        );

        Event::listen(
            \Illuminate\Mail\Events\MessageSent::class,
            [MailCapture::class, 'handleSent']
        );
    }

    protected function registerLogHandler()
    {
        $this->app->make('log')->pushHandler(
            app(DebugFlowLogHandler::class)
        );
    }

    protected function registerEventCapture()
    {
        app(EventCapture::class)->register();
    }

    protected function registerCacheCapture()
    {
        Event::listen(
            \Illuminate\Cache\Events\CacheHit::class,
            [CacheCapture::class, 'handleCacheHit']
        );

        Event::listen(
            \Illuminate\Cache\Events\CacheMissed::class,
            [CacheCapture::class, 'handleCacheMissed']
        );

        Event::listen(
            \Illuminate\Cache\Events\KeyWritten::class,
            [CacheCapture::class, 'handleKeyWritten']
        );

        Event::listen(
            \Illuminate\Cache\Events\KeyForgotten::class,
            [CacheCapture::class, 'handleKeyForgotten']
        );
    }

    protected function registerJobCapture()
    {
        Queue::before(function (\Illuminate\Queue\Events\JobProcessing $event) {
            app(JobCapture::class)->handleJobProcessing($event);
        });

        Queue::after(function (\Illuminate\Queue\Events\JobProcessed $event) {
            app(JobCapture::class)->handleJobProcessed($event);
        });

        Queue::failing(function (\Illuminate\Queue\Events\JobFailed $event) {
            app(JobCapture::class)->handleJobFailed($event);
        });
    }
}
