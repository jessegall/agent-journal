<?php

declare(strict_types=1);

namespace App\Processes\Commands\StartProcess;

use App\Access\Dtos\Admission;
use App\Access\Dtos\AdmissionRefusal;
use App\Agents\Models\AgentSession;
use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Exceptions\StartProcessRefused;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\Sessions\Contracts\CurrentSession;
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
        private CurrentSession $session,
        private RequestKey $requestKey,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * @return Generator<int, RecordProcessRunCommand, Admission, int|ProcessRefusalData>
     *
     * @throws StartProcessRefused
     */
    public function handle(StartProcessCommand $command): Generator
    {
        $session = AgentSession::findById($this->session->sessionId());

        if ($session->container_id === null) {
            throw StartProcessRefused::noContainer();
        }

        $folder = $command->folder ?? '.';
        $context = ExecutionContext::inFolder($folder);

        $requestKey = $this->requestKey->requireFor(StartProcessCommand::class);

        $admission = yield new RecordProcessRunCommand($command->line, $context, $requestKey);

        $refusal = $admission->decision;

        if ($refusal instanceof AdmissionRefusal) {
            return ProcessRefusalData::fromAdmissionRefusal($refusal, $this->texts);
        }

        $run = ProcessRun::findForAnyActor($admission->runId());
        // The run executes its words itself, with no shell, so a line it cannot run that way is refused before it is kept.
        $run->plan->watchedArguments();
        $run->watchIn($session->id, $session->container_id, CarbonImmutable::now());
        $output = ProcessOutput::create($run);
        $output->moveOn(0);

        return $output->number;
    }
}
