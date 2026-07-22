<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Whilesmart\Feedback\FeedbackServiceProvider;
use Whilesmart\Forms\FormsServiceProvider;
use Whilesmart\OwnerAccess\OwnerAccessServiceProvider;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function defineDatabaseMigrations(): void
    {
        // Feedback links to eloquent-forms submissions, so the forms tables
        // must exist alongside the feedback tables under test.
        $this->loadMigrationsFrom(dirname(__DIR__).'/vendor/whilesmart/eloquent-forms/database/migrations');
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            OwnerAccessServiceProvider::class,
            FormsServiceProvider::class,
            FeedbackServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('feedback.route_middleware', ['api']);
    }
}
