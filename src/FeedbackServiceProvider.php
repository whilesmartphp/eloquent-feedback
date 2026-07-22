<?php

namespace Whilesmart\Feedback;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Whilesmart\Feedback\Contracts\SentimentAnalyzer;
use Whilesmart\Feedback\Listeners\RecordFeedbackFromSubmission;
use Whilesmart\Feedback\Support\NullSentimentAnalyzer;
use Whilesmart\Forms\Events\FormSubmittedEvent;

class FeedbackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/feedback.php', 'feedback');

        $this->app->bindIf(SentimentAnalyzer::class, NullSentimentAnalyzer::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/feedback.php' => config_path('feedback.php'),
        ], 'feedback-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'feedback-migrations');

        Event::listen(FormSubmittedEvent::class, RecordFeedbackFromSubmission::class);

        if (config('feedback.register_routes', true)) {
            $prefix = config('feedback.route_prefix', 'api');

            Route::middleware(config('feedback.route_middleware', ['api', 'auth:sanctum']))
                ->prefix($prefix)
                ->group(__DIR__.'/../routes/api.php');

            Route::middleware(config('feedback.public_middleware', ['api']))
                ->prefix($prefix)
                ->group(__DIR__.'/../routes/public.php');
        }
    }
}
