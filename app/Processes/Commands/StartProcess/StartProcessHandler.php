<?php

declare(strict_types=1);

namespace App\Processes\Commands\StartProcess;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Data\RecordedProcessRunData;
use App\Processes\Data\StartedProcess;
use App\Processes\Dtos\ShellCommand;
use App\Processes\Dtos\WatchedLine;
use App\Processes\Enums\ShellDialect;
use App\Processes\Exceptions\StartProcessRefused;
use App\Processes\ShellCommandParser;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Sessions\Contracts\CurrentSession;
use App\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Shell\Commands\WriteShellCommandReader\WriteShellCommandReaderCommand;
use App\Support\Syntax\TreeParser;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Starts the run in the agent's own container and gives back its output number. A started process runs on behind
 * the agent from the start, so its output is moved on at once and its work attached: the agent is told when it ends.
 */
#[Atomic]
final readonly class StartProcessHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(

        // ----------[ Dependencies ]----------

        private CurrentSession $session,
        private RequestKey $requestKey,
        private ShellCommandParser $parser,
        private TreeParser $syntax,
        private AgentTextRenderer $texts,

    ) {}

    /**
     * @return Generator<int, ClassifyShellCommandCommand|WriteShellCommandReaderCommand|RecordProcessRunCommand, string|RecordedProcessRunData, StartedProcess|ProcessRefusalData>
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
            yield new ClassifyShellCommandCommand(program: $program, group: $group);
        }

        $program = $this->firstProgram($parsed);

        if ($this->hasRequestedProgramReader($program, $command)) {
            yield new ClassifyShellCommandCommand(program: $program, group: $group);
            yield new WriteShellCommandReaderCommand(program: $program, reader: $command->reader);
        }

        $result = yield from $this->childResult(new RecordProcessRunCommand(
            line: $watched->line,
            dialect: ShellDialect::Bash,
            folder: $command->folder ?? '.',
            requestKey: $requestKey,
        ));

        return $this->presentStart($result, $session, $command, $watched);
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

    private function presentStart(
        RecordedProcessRunData $result,
        AgentSession $session,
        StartProcessCommand $command,
        WatchedLine $watched,
    ): StartedProcess|ProcessRefusalData {
        $outcome = $result->outcome;

        if ($this->isProcessRefusalData($outcome)) {
            return $outcome;
        }

        $run = ProcessRunResolver::one($outcome->runId)->resolve();
        $run->watchIn($session->id, CarbonImmutable::now(), $command->name);
        $output = $run->createProcessOutput();
        $output->moveOn(0);

        return new StartedProcess($output->number, $this->noticeOf($watched));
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
