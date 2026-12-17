<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A driver that runs its program once for each prompt, shown with its provider's mark and watched by a folder scan.
 */
abstract readonly class OneShotDriver implements Driver
{
    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * The run that calls the program once for each prompt.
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
    public static function offlineNotice(): Option
    {
        return None::create();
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
    public static function busyNotice(DriverRun $run): Option
    {
        return Option::fromValue(__('core.drivers.busy_working'))->filter($run->isTurnOpen(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function driverOn(Account $account): Option
    {
        return Some::create($account->provider->agentDriver());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function endsProcessesWithContainer(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function stopsTurnInContainer(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function readsUploadsInContainer(): bool
    {
        return true;
    }
}
