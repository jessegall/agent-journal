<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Concerns\CleansUpContainer;
use App\Drivers\FolderScanWatcher;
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
     */
    #[Override]
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        $arguments = self::argumentsOf($start);
        $process = $start->processStart(CodexAccountProvider::KEY, $arguments);
        $connection = $this->launcher->start($process->stayingOpen($arguments));
        $run = new AppServerRun($connection, $events);

        $run->initialize($start);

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

    /**
     * The app server's arguments with the start's effort, compaction and instructions.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    private static function argumentsOf(DriverStartOptions $start): array
    {
        return [
            ...self::ARGUMENTS,
            ...HookProtocol::effortArguments($start),
            ...HookProtocol::compactionArguments($start),
            ...HookProtocol::REASONING_SUMMARY_ARGUMENTS,
            ...HookProtocol::instructionArguments($start),
            ...HookProtocol::toolArguments($start),
            ...HookProtocol::webArguments($start),
        ];
    }
}
