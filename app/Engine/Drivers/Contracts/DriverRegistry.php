<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Shell\Contracts\ProcessLauncher;

/**
 * Every driver by its class, and the class of each key a driver is stored under, as the account providers name them.
 */
interface DriverRegistry
{
    /**
     * The driver of the class.
     *
     * @param  class-string<Driver>  $class
     * @return Driver
     */
    public function driverFor(string $class): Driver;

    /**
     * The class of the driver stored under the key.
     *
     * @param  string  $key
     * @return class-string<Driver>
     */
    public function classOf(string $key): string;

    /**
     * The keys every driver is stored under.
     *
     * @return list<string>
     */
    public function keys(): array;

    /**
     * The keys of the drivers whose agent works in its container on the journal's server.
     *
     * @return list<string>
     */
    public function containerKeys(): array;

    /**
     * The keys of the drivers whose agent works outside the journal's containers, on the user's machine.
     *
     * @return list<string>
     */
    public function machineKeys(): array;

    /**
     * The file watcher of the driver.
     *
     * @param  class-string<Driver>  $class
     * @return FileWatcher
     */
    public function fileWatcherFor(string $class): FileWatcher;

    /**
     * The launcher that runs the background processes of the driver's runs.
     *
     * @param  class-string<Driver>  $class
     * @return ProcessLauncher
     */
    public function processLauncherFor(string $class): ProcessLauncher;

    /**
     * How the driver is shown.
     *
     * @param  class-string<Driver>  $class
     * @return DriverMarkData
     */
    public function markOf(string $class): DriverMarkData;
}
