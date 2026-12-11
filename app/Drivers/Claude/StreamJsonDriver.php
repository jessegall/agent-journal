<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEvents;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStart;
use App\Engine\Drivers\ProgramStart;

/**
 * Claude in its stream-json mode: one long-running program that takes user messages as JSON lines on its input and
 * writes its answers as JSON lines.
 */
final readonly class StreamJsonDriver implements Driver
{
    public const string KEY = 'claude.stream-json';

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
    public function start(DriverStart $start, DriverEvents $events): RunningDriver
    {
        $arguments = self::argumentsFor($start);

        $program = new ProgramStart(
            self::PROGRAM,
            $arguments,
            $start->workingDirectory,
            $start->accountId,
            $start->environment,
        );

        $connection = $this->launcher->launch($program);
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
    private static function argumentsFor(DriverStart $start): array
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
            $start->model,
            ...self::effortArguments($start),
            ...self::SETTINGS,
            ...$session,
        ];
    }

    /**
     * The arguments that set how hard the model thinks; none when the start leaves it to the program.
     *
     * @return list<string>
     */
    private static function effortArguments(DriverStart $start): array
    {
        return $start->effort->map(static fn (string $effort): array => ['--effort', $effort])->getOrElse([]);
    }

    public function mark(): DriverMarkData
    {
        return AccountProvider::Claude->mark();
    }
}
