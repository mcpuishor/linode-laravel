<?php

namespace Mcpuishor\LinodeLaravel\Tests;

use Illuminate\Support\Facades\Http;
use Mcpuishor\LinodeLaravel\LinodeLaravelServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        // Http::fake() only stubs URLs that match; anything else falls through
        // to the real network. Without this the suite silently made live calls
        // to api.linode.com whenever a stub drifted out of sync.
        Http::preventStrayRequests();
    }

    /**
     * Get package providers.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            LinodeLaravelServiceProvider::class,
        ];
    }

    /**
     * Define environment setup.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function defineEnvironment($app): void
    {
        // Setup default database to use sqlite :memory:
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);

        // Set Linode API key for testing
        $app['config']->set('linode.api_key', 'test-api-key');
    }
}
