<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\FolderScanWatcher;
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
 * Codex as its app server: one long-running program spoken to in JSON-RPC over its standard input and output, with a
 * thread that holds the session and a turn for each prompt.
 */
final readonly class AppServerDriver implements Driver
{
    /**
     * The arguments.
     */
    private const array ARGUMENTS = [
        'app-server',
        '--stdio',
    ];

    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        $program = $start->programStart(CodexAccountProvider::KEY, self::argumentsOf($start));

        $connection = $this->launcher->start($program);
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

    /**
     * The app server's arguments with the start's effort and instructions.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    private static function argumentsOf(DriverStartOptions $start): array
    {
        return [
            ...self::ARGUMENTS,
            ...HookProtocol::effortArguments($start),
            ...HookProtocol::instructionArguments($start),
        ];
    }
}
