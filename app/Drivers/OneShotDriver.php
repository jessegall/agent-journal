<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Concerns\CleansUpContainer;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Contracts\LaunchableDriver;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\BusyPeriod;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Override;

/**
 * A driver that runs its driver once for each prompt, shown with its provider's mark and watched by a folder scan.
 */
abstract readonly class OneShotDriver implements LaunchableDriver
{
    use CleansUpContainer;

    public function __construct(private DriverLauncher $launcher) {}

    /**
     * The run that calls the driver once for each prompt.
     *
     * @return class-string<OneShotRun>
     */
    abstract protected static function runClass(): string;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        $run = static::runClass();

        return new $run($this->launcher, $start, $events);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function sessionKey(): string
    {
        return static::key();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mark(): DriverMarkData
    {
        $provider = static::provider();

        return new $provider()->mark();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileWatcher(): FileWatcher
    {
        return new FolderScanWatcher();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function processLauncher(): string
    {
        return ProcessLauncher::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function settingsNote(): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function busyWhile(): BusyPeriod
    {
        return BusyPeriod::Turn;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function lifetime(): RunLifetime
    {
        return RunLifetime::Turn;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function driverOn(AccountResource $account): Option
    {
        return Some::create($account->provider->agentDriver());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function worksInAgentContainer(): bool
    {
        return true;
    }
}
