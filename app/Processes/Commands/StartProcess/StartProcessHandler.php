<?php

declare(strict_types=1);

namespace App\Processes\Commands\StartProcess;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Data\RecordedProcessRunData;
use App\Processes\Data\StartedProcess;
use App\Processes\Dtos\WatchedLine;
use App\Processes\Enums\ShellDialect;
use App\Processes\Exceptions\StartProcessRefused;
use App\Processes\Models\ProcessOutput;
use App\Processes\ShellCommandParser;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Sessions\Contracts\CurrentSession;
use App\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Shell\Commands\WriteShellCommandReader\WriteShellCommandReaderCommand;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Syntax\TreeParser;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Starts the run in the agent's own container and gives back its output number. A started process runs on behind
 * the agent from the start, so its output is moved on at once and its work attached: the agent is told when it ends.
 */
#[AtomicChildren('A refused admission and its reason commit with the process request.')]
final readonly class StartProcessHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        #[Resolver]
        private AgentSessionResolver $agent,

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
        $session = $this->sessionWithContainer();

        $requestKey = $this->requestKey->requireFor(StartProcessCommand::class);
        $watched = $this->watchedLine($command->line);
        $parsed = $this->parser->parse($watched->line, ShellDialect::Bash);

        foreach ($parsed->unknownPrograms() as $program) {
            yield new ClassifyShellCommandCommand($program, $command->group);
        }

        if ($command->reader !== null && $parsed->segments !== []) {
            $program = $parsed->segments[0]->program;

            yield new ClassifyShellCommandCommand($program, $command->group);

            yield new WriteShellCommandReaderCommand($program, $command->reader);
        }

        $result = (yield from Child::run(new RecordProcessRunCommand(
            $watched->line,
            ShellDialect::Bash,
            $command->folder ?? '.',
            $requestKey,
        )))->get();

        return $this->presentStart($result, $session, $command, $watched);
    }

    /**
     * What the agent is told when its line was changed before it ran: a pipe was dropped.
     */
    private function noticeOf(WatchedLine $watched): string|null
    {
        if (! $watched->hasDroppedPipe) {
            return null;
        }

        return $this->texts->render('core.processes.pipe_dropped');
    }

    private function sessionWithContainer(): AgentSession
    {
        $session = $this->agent->one($this->session->sessionId())->resolve();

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

        if ($outcome instanceof ProcessRefusalData) {
            return $outcome;
        }

        $run = $this->run->forAnyoneWithId($outcome->runId)->one()->resolve();
        $run->watchIn($session->id, CarbonImmutable::now(), $command->name);
        $output = ProcessOutput::create($run);
        $output->moveOn(0);

        return new StartedProcess($output->number, $this->noticeOf($watched));
    }
}
