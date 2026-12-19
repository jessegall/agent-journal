<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Exceptions\DriverUnknown;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Illuminate\Contracts\Container\Container;
use Override;

/**
 * Every driver by its class, and the class of each key a driver is stored under, as the account providers name them.
 */
final readonly class DriverRegistry implements Contracts\DriverRegistry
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
     * {@inheritDoc}
     */
    #[Override]
    public function driverFor(string $class): Driver
    {
        return $this->container->make($class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classOf(string $key): string
    {
        return $this->classes[$key] ?? throw DriverUnknown::for($key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keys(): array
    {
        return array_keys($this->classes);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containerKeys(): array
    {
        return array_keys(array_filter($this->classes, self::worksInAgentContainer(...)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function machineKeys(): array
    {
        return array_keys(array_filter($this->classes, self::worksOnMachine(...)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileWatcherFor(string $class): FileWatcher
    {
        return $this->driverFor($class)->fileWatcher();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function processLauncherFor(string $class): ProcessLauncher
    {
        return $this->container->make($class::processLauncher());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
