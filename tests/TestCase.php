<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Tests;

use Illuminate\Support\Carbon;
use Orchestra\Testbench\TestCase as Orchestra;
use Thehouseofel\Holidays\HolidaysServiceProvider;

abstract class TestCase extends Orchestra
{
    protected string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'laravel-holidays-tests-' . uniqid();

        parent::setUp();

        Carbon::setTestNow('2026-06-15 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        if (is_dir($this->tempDir)) {
            foreach (glob($this->tempDir . DIRECTORY_SEPARATOR . '*') as $file) {
                @unlink($file);
            }
            @rmdir($this->tempDir);
        }

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [HolidaysServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.timezone', 'Europe/Madrid');
        $app['config']->set('app.locale', 'es');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('holidays.compiled_path', $this->tempDir . DIRECTORY_SEPARATOR . 'holidays.php');
        $app['config']->set('holidays.export.path', $this->tempDir . DIRECTORY_SEPARATOR . 'holidays.csv');
    }

    protected function useDatabaseDriver($app): void
    {
        $app['config']->set('holidays.driver', 'database');
        $app['config']->set('database.default', 'testing');
    }

    protected function useBarcelonaDefaults($app): void
    {
        $app['config']->set('holidays.defaults.region', 'es-ct');
        $app['config']->set('holidays.defaults.city', 'barcelona');
    }
}
