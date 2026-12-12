<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\FolderScanWatcher;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\ProgramStartOptions;

/**
 * Claude in its stream-json mode: one long-running program that takes user messages as JSON lines on its input and
 * writes its answers as JSON lines.
 */
final readonly class StreamJsonDriver implements Driver
{
    private const string PROGRAM = 'claude';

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
     * The agent image holds the journal's own MCP servers and settings as Claude's managed configuration, which Claude
     * refuses to combine with a strict MCP configuration of its own.
     */
    private const array SETTINGS = [
        '--setting-sources',
        'project',
    ];

    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * Starts a run of Claude Code that talks over streamed JSON lines.
     */
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        $arguments = self::argumentsFor($start);

        $program = new ProgramStartOptions(
            $start->actorId,
            self::PROGRAM,
            $arguments,
            $start->workingFolder,
            $start->accountId,
            $start->environment,
            $start->mounts,
        );

        $connection = $this->launcher->start($program);
        $run = new StreamJsonRun($connection, $events);
        $sessionId = $start->resumedSessionId->getOrElse($start->newSessionId);
        $run->initialize($sessionId);

        return $run;
    }

    /**
     * Gives the program arguments, resuming the earlier session or opening a new one.
     *
     * @return list<string>
     */
    private static function argumentsFor(DriverStartOptions $start): array
    {
        $session = $start->resumedSessionId
            ->map(static fn (string $id): array => [
                '--resume',
                $id,
            ])
            ->getOrElse(['--session-id', $start->newSessionId]);

        return [
            ...self::ARGUMENTS,
            '--model',
            $start->model->key(),
            ...HookProtocol::effortArguments($start),
            ...self::SETTINGS,
            ...$session,
        ];
    }

    public static function key(): string
    {
        return 'claude.stream-json';
    }

    public static function provider(): string
    {
        return ClaudeAccountProvider::class;
    }

    public function mark(): DriverMarkData
    {
        return new ClaudeAccountProvider()->mark();
    }

    public function fileWatcher(): FileWatcher
    {
        return new FolderScanWatcher();
    }
}
