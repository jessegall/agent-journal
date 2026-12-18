<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Exceptions\DriverUnknown;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Illuminate\Contracts\Container\Container;

/**
 * Every driver by its class, and the class of each key a driver is stored under, as the account providers name them.
 */
final readonly class DriverRegistry
{
    /**
     * @var array<string, class-string<Driver>>
     */
    private array $classes;

    /**
     * @param  Container  $container
     * @param  list<class-string<Driver>>  $drivers
     */
    public function __construct(private Container $container, array $drivers)
    {
        $this->classes = ClassesByKey::of($drivers, self::keyOf(...));
    }

    /**
     * The driver of the class.
     *
     * @param  class-string<Driver>  $class
     * @return Driver
     */
    public function driverFor(string $class): Driver
    {
        return $this->container->make($class);
    }

    /**
     * The class of the driver stored under the key.
     *
     * @param  string  $key
     * @return class-string<Driver>
     */
    public function classOf(string $key): string
    {
        return $this->classes[$key] ?? throw DriverUnknown::for($key);
    }

    /**
     * The keys every driver is stored under.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->classes);
    }

    /**
     * The keys of the drivers whose agent works in its container on the journal's server.
     *
     * @return list<string>
     */
    public function containerKeys(): array
    {
        return array_keys(array_filter($this->classes, self::worksInAgentContainer(...)));
    }

    /**
     * The keys of the drivers whose agent works outside the journal's containers, on the user's machine.
     *
     * @return list<string>
     */
    public function machineKeys(): array
    {
        return array_keys(array_filter($this->classes, self::worksOnMachine(...)));
    }

    /**
     * The file watcher of the driver.
     *
     * @param  class-string<Driver>  $class
     * @return FileWatcher
     */
    public function fileWatcherFor(string $class): FileWatcher
    {
        return $this->driverFor($class)->fileWatcher();
    }

    /**
     * The launcher that runs the background processes of the driver's runs.
     *
     * @param  class-string<Driver>  $class
     * @return ProcessLauncher
     */
    public function processLauncherFor(string $class): ProcessLauncher
    {
        return $this->container->make($class::processLauncher());
    }

    /**
     * The notice that an agent of the driver is offline while no run of it is active; none for one never offline.
     *
     * @param  class-string<Driver>  $class
     * @return Option<string>
     */
    public function offlineNoticeOf(string $class): Option
    {
        return $this->driverFor($class)::offlineNotice();
    }

    /**
     * How the driver is shown.
     *
     * @param  class-string<Driver>  $class
     * @return DriverMarkData
     */
    public function markOf(string $class): DriverMarkData
    {
        return $this->driverFor($class)->mark();
    }

    /**
     * The key a driver class is stored under.
     *
     * @param  class-string<Driver>  $class
     * @return string
     */
    private static function keyOf(string $class): string
    {
        return $class::key();
    }

    /**
     * Whether the driver's agent works in its container.
     *
     * @param  class-string<Driver>  $class
     * @return bool
     */
    private static function worksInAgentContainer(string $class): bool
    {
        return $class::worksInAgentContainer();
    }

    /**
     * Whether the driver's agent works on the user's machine.
     *
     * @param  class-string<Driver>  $class
     * @return bool
     */
    private static function worksOnMachine(string $class): bool
    {
        return ! $class::worksInAgentContainer();
    }
}
