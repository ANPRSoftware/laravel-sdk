<?php

namespace Anpr\LaravelSdk\Tests;

use Anpr\LaravelSdk\AnprServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [AnprServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('anpr.api_key', 'test-key');
        $app['config']->set('anpr.base_url', 'https://api.anpr.test');
        $app['config']->set('anpr.retries.times', 2);
        $app['config']->set('anpr.retries.sleep_ms', 0);
    }

    protected function fixture(string $name): array
    {
        return json_decode(
            file_get_contents(__DIR__ . "/../src/Testing/Fixtures/{$name}.json"),
            true
        );
    }

    protected function image(): string
    {
        return __DIR__ . '/../testimage_1.jpg';
    }
}
