<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\StartProcess;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Contracts\RequestKey;
use App\Deprecated\Processes\Commands\MoveOutputOn\MoveOutputOnCommand;
use App\Deprecated\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Deprecated\Processes\Data\ProcessRefusalData;
use App\Deprecated\Processes\Data\RecordedProcessRunData;
use App\Deprecated\Processes\Data\StartedProcess;
use App\Deprecated\Processes\Dtos\ShellCommand;
use App\Deprecated\Processes\Dtos\WatchedLine;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Exceptions\StartProcessRefused;
use App\Deprecated\Processes\ShellCommandParser;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Sessions\Contracts\CurrentSession;
use App\Deprecated\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Deprecated\Shell\Commands\WriteShellCommandReader\WriteShellCommandReaderCommand;
use App\Deprecated\Support\Syntax\TreeParser;
use Carbon\CarbonImmutable;
use Generator;
use App\Deprecated\Processes\Commands\StartProcess\StartProcessCommand;

/**
 * Starts the run in the agent's own container and gives back its output number. A started process runs on behind
 * the agent from the start, so its output is moved on at once and its work attached: the agent is told when it ends.
 *
 * @deprecated
 */
#[Atomic]
final readonly class StartProcessHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(
        private CurrentSession $session,
        private RequestKey $requestKey,
        private ShellCommandParser $parser,
        private TreeParser $syntax,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * @return Generator<int, ClassifyShellCommandCommand|WriteShellCommandReaderCommand|RecordProcessRunCommand|MoveOutputOnCommand, string|int|RecordedProcessRunData, StartedProcess|ProcessRefusalData>
     *
     * @throws StartProcessRefused
     */
    public function handle(StartProcessCommand $command): Generator
    {
        $group = $command->group;

        $session = $this->sessionWithContainer();
        $requestKey = $this->requestKey->requireFor(StartProcessCommand::class);
        $watched = $this->watchedLine($command->line);
        $parsed = $this->parser->parse($watched->line, ShellDialect::Bash);

        foreach ($parsed->unknownPrograms() as $program) {
            yield new ClassifyShellCommandCommand(program: $program, group: $group, projectSelectionKey: $command->projectSelectionKey);
        }

        $program = $this->firstProgram($parsed);

        if ($this->hasRequestedProgramReader($program, $command)) {
            yield new ClassifyShellCommandCommand(program: $program, group: $group, projectSelectionKey: $command->projectSelectionKey);
            yield new WriteShellCommandReaderCommand(program: $program, reader: $command->reader);
        }

        $result = yield from $this->childResult(new RecordProcessRunCommand(
            line: $watched->line,
            dialect: ShellDialect::Bash,
            folder: $command->folder ?? '.',
            requestKey: $requestKey,
            projectSelectionKey: $command->projectSelectionKey,
        ));

        $outcome = $result->outcome;

        if ($this->isProcessRefusalData($outcome)) {
            return $outcome;
        }

        $run = ProcessRunResolver::one($outcome->runId)->resolve();

        $run->watchIn($session->id, CarbonImmutable::now(), $command->name);

        $number = yield from $this->childResult(new MoveOutputOnCommand($run->id, 0));

        return new StartedProcess($number, $this->noticeOf($watched));
    }

    /**
     * What the agent is told when its line was changed before it ran: a pipe was dropped.
     */
    private function noticeOf(WatchedLine $watched): string|null
    {
        if (! $this->hasDroppedPipe($watched)) {
            return null;
        }

        return $this->texts->render('core.processes.pipe_dropped');
    }

    private function firstProgram(ShellCommand $parsed): string|null
    {
        return $parsed->segments[0]->program ?? null;
    }

    private function sessionWithContainer(): AgentSession
    {
        $session = AgentSessionResolver::one($this->session->sessionId())->resolve();

        if ($session->container_id === null) {
            throw StartProcessRefused::noContainer();
        }

        return $session;
    }

    private function watchedLine(string $line): WatchedLine
    {
        $tree = $this->syntax->parse($line, ShellDialect::Bash);

        return WatchedLine::of($tree);
    }

    /** @phpstan-assert-if-true ProcessRefusalData $outcome */
    private function isProcessRefusalData(mixed $outcome): bool
    {
        return $outcome instanceof ProcessRefusalData;
    }

    /** @phpstan-assert-if-true !=null $program */
    private function hasRequestedProgramReader(
        string|null $program,
        StartProcessCommand $command,
    ): bool {
        return $program !== null && $command->reader !== null;
    }

    private function hasDroppedPipe(WatchedLine $watched): bool
    {
        return (bool) ($watched->hasDroppedPipe);
    }
}
