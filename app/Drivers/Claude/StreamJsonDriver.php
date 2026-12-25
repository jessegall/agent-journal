<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\Concerns\CleansUpContainer;
use App\Drivers\FolderScanWatcher;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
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
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Override;

/**
 * Claude in its stream-json mode: one long-running driver that takes user messages as JSON lines on its input and
 * writes its answers as JSON lines.
 */
final readonly class StreamJsonDriver implements LaunchableDriver
{
    use CleansUpContainer;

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

    /**
     * The environment variable that names after how many tokens Claude compacts its context.
     */
    private const string COMPACT_VARIABLE = 'CLAUDE_CODE_AUTO_COMPACT_WINDOW';

    public function __construct(private DriverLauncher $launcher) {}

    /**
     * Starts a run of Claude Code that talks over streamed JSON lines.
     */
    #[Override]
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        $process = self::compactingStartOf($start)->processStart(
            ClaudeAccountProvider::KEY,
            self::argumentsFor($start),
        );

        $sessionId = $start->resumedSessionId->getOrElse($start->newSessionId);
        $lastingArguments = ClaudeArgumentBuilder::resuming($start, $sessionId);
        $connection = $this->launcher->start($process->stayingOpen($lastingArguments));
        $run = new StreamJsonRun($connection, $events);

        $this->initialize($run, $start, $sessionId);

        return $run;
    }

    /**
     * Waits for the driver to accept a conversation being moved before it can receive a prompt.
     */
    private function initialize(StreamJsonRun $run, DriverStartOptions $start, string $sessionId): void
    {
        $initialized = $run->initialize($sessionId);

        if ($start->isMovingSession && ! $initialized) {
            $run->stop();

            throw DriverStartRefused::sessionResumeFailed();
        }
    }

    /**
     * The start with how many tokens the context holds before Claude compacts it, when the start names that.
     */
    private static function compactingStartOf(DriverStartOptions $start): DriverStartOptions
    {
        if ($start->compactWindow === 0) {
            return $start;
        }

        return $start->withEnvironment(
            new EnvironmentVariableBag()->with(self::COMPACT_VARIABLE, (string) $start->compactWindow),
        );
    }

    /**
     * Gives the driver arguments, resuming the earlier session or opening a new one.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    private static function argumentsFor(DriverStartOptions $start): array
    {
        $session = $start->resumedSessionId
            ->map(ClaudeArgumentBuilder::resuming($start, ?))
            ->getOrCall(static fn (): array => ClaudeArgumentBuilder::opening($start, $start->newSessionId));

        return [...self::ARGUMENTS, ...$session];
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
