<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DisposableDriver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Contracts\LaunchableDriver;
use App\Engine\Drivers\Contracts\NativeDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Drivers\Exceptions\DriverUnknown;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Illuminate\Container\Container;
use Override;

/**
 * Every driver by its class, and the class of each key a driver is stored under, as the account providers name them.
 *
 * @extends KeyedClassRegistry<Driver>
 */
final readonly class DriverRegistry extends KeyedClassRegistry implements Contracts\DriverRegistry
{
    /**
     * @param  list<class-string<Driver>>  $drivers
     * @param  list<class-string<DisposableDriver>>  $disposableDrivers
     */
    public function __construct(array $drivers, private readonly array $disposableDrivers = [])
    {
        parent::__construct($drivers);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function driverFor(string $class): Driver
    {
        return self::current()->make($class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function launchableFor(string $class, Account $account): LaunchableDriver
    {
        $provider = $class::provider();

        $account->assertProvider(new $provider());

        $driver = $this->driverFor($class);

        if (! $driver instanceof LaunchableDriver) {
            throw DriverStartRefused::notLaunchable();
        }

        return $driver;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function disposableFor(AccountProvider $provider): Option
    {
        $class = array_find(
            $this->disposableDrivers,
            static fn (string $driver): bool => $driver::provider() === $provider::class,
        );

        return Option::fromValue($class)->map(
            static fn (string $driver): DisposableDriver => self::current()->make($driver),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function has(string $class): bool
    {
        return in_array($class, $this->classes, true);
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
        return self::current()->make($class::processLauncher());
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
     * {@inheritDoc}
     */
    #[Override]
    protected static function keyOf(string $class): string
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
     * Whether the driver's agent works on the user's machine; a driver that runs inside another has no place itself.
     *
     * @param  class-string<Driver>  $class
     * @return bool
     */
    private static function worksOnMachine(string $class): bool
    {
        return ! $class::worksInAgentContainer() && ! is_a($class, NativeDriver::class, true);
    }

    /**
     * The container of the running request, job or tick: the registry lives as long as the worker, a driver's services
     * belong to the one request.
     */
    private static function current(): Container
    {
        return Container::getInstance();
    }
}
