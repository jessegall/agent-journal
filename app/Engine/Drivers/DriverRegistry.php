<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Exceptions\DriverUnknown;
use Illuminate\Contracts\Container\Container;
use PhpOption\Option;

/**
 * Every driver by its key, such as claude.stream-json, as the drivers' service provider lists them by hand.
 */
final readonly class DriverRegistry
{
    /**
     * @param  array<string, class-string<Driver>>  $drivers
     */
    public function __construct(private Container $container, private array $drivers) {}

    /**
     * The driver listed under the key.
     */
    public function driverFor(string $key): Driver
    {
        $class = $this->drivers[$key] ?? throw DriverUnknown::for($key);

        return $this->container->make($class);
    }

    /**
     * The file watcher of the driver listed under the key; none for a key no driver is listed under, such as a run
     * opened before runs kept their driver.
     *
     * @return Option<FileWatcher>
     */
    public function fileWatcherFor(string $key): Option
    {
        $class = Option::fromArraysValue($this->drivers, $key);

        return $class->map(fn (string $driver): FileWatcher => $this->container->make($driver)->fileWatcher());
    }

    /**
     * How the driver listed under the key is shown.
     */
    public function markOf(string $key): DriverMarkData
    {
        return $this->driverFor($key)->mark();
    }
}
