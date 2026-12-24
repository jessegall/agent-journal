<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessHost;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Illuminate\Container\Attributes\Bind;

/**
 * Every driver by its class, and the class of each key a driver is stored under, as the account providers name them.
 */
#[Bind(Drivers\DriverRegistry::class)]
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
     * The driver of the class for a start by the journal itself on the account; refused for a driver only a terminal
     * starts, and for an account of another provider.
     *
     * @param  class-string<Driver>  $class
     * @param  Account  $account
     * @return LaunchableDriver
     */
    public function launchableFor(string $class, Account $account): LaunchableDriver;

    /**
     * What answers one prompt on the provider's accounts; none for a provider that cannot do that.
     *
     * @param  AccountProvider  $provider
     * @return Option<DisposableDriver>
     */
    public function disposableFor(AccountProvider $provider): Option;

    /**
     * Whether a driver of the class is listed.
     *
     * @param  string  $class
     * @return bool
     *
     * @phpstan-assert-if-true class-string<Driver> $class
     */
    public function has(string $class): bool;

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
     * The launcher that runs the background processes there: in the driver's runs, or in the journal itself.
     *
     * @param  class-string<ProcessHost>  $class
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
