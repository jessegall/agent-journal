<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Concerns\CleansUpContainer;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Contracts\LaunchableDriver;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Dto\UsageReporting;
use App\Engine\Drivers\Enums\BusyPeriod;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Drivers\Exceptions\SessionNotResumed;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Override;

/**
 * Codex as its app server: one long-running driver spoken to in JSON-RPC over its standard input and output, with a
 * thread that holds the session and a turn for each prompt.
 */
final readonly class AppServerDriver implements LaunchableDriver
{
    use CleansUpContainer;

    private const array ARGUMENTS = ['app-server', '--stdio'];

    public function __construct(private DriverLauncher $launcher) {}

    /**
     * {@inheritDoc}
     *
     * @throws SessionNotResumed when it did not take up the earlier conversation
     */
    #[Override]
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        $process = $start->processStart(CodexAccountProvider::KEY, self::ARGUMENTS);
        // Codex goes on with the model of a thread it still holds, so another model takes a driver of its own.
        $lasting = [...self::ARGUMENTS, $start->model->key(), RunSettings::ofStart($start)->toToml()];
        $connection = $this->launcher->start($process->stayingOpen($lasting));
        $run = new AppServerRun($connection, $events);

        if (! $run->initialize($start) && $start->resumedSessionId->isDefined()) {
            $run->stop();

            throw SessionNotResumed::byDriver($run->threadError());
        }

        return $run;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'codex.app-server';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function provider(): string
    {
        return CodexAccountProvider::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function sessionKey(): string
    {
        return self::key();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mark(): DriverMarkData
    {
        return new CodexAccountProvider()->mark();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileWatcher(): FileWatcher
    {
        return new CodexPatchWatcher();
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
    public static function usageReporting(): UsageReporting
    {
        return new UsageReporting();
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
    public static function driverOn(AccountContract $account): Option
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
