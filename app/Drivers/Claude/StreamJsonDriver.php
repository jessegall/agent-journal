<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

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
 * Claude in its stream-json mode: one long-running program that takes user messages as JSON lines on its input and
 * writes its answers as JSON lines.
 */
final readonly class StreamJsonDriver implements Driver
{
    /**
     * The arguments.
     */
    private const array ARGUMENTS = [
        '--print',
        '--verbose',
        '--input-format',
        'stream-json',
        '--output-format',
        'stream-json',
        '--include-partial-messages',
        '--replay-user-messages',
    ];

    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * Starts a run of Claude Code that talks over streamed JSON lines.
     */
    #[Override]
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        $program = $start->programStart(ClaudeAccountProvider::KEY, self::argumentsFor($start));

        $connection = $this->launcher->start($program);
        $run = new StreamJsonRun($connection, $events);
        $sessionId = $start->resumedSessionId->getOrElse($start->newSessionId);

        $run->initialize($sessionId);

        return $run;
    }

    /**
     * Gives the program arguments, resuming the earlier session or opening a new one.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    private static function argumentsFor(DriverStartOptions $start): array
    {
        $session = $start->resumedSessionId
            ->map(static fn (string $id): array => ClaudeProgram::resuming($start, $id))
            ->getOrCall(static fn (): array => ClaudeProgram::opening($start, $start->newSessionId));

        return [
            ...self::ARGUMENTS,
            ...$session,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'claude.stream-json';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function provider(): string
    {
        return ClaudeAccountProvider::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mark(): DriverMarkData
    {
        return new ClaudeAccountProvider()->mark();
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
