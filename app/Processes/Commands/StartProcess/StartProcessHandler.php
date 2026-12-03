<?php

declare(strict_types=1);

namespace App\Processes\Commands\StartProcess;

use App\Access\Contracts\ShellAdmission;
use App\Access\Dtos\AdmissionRefusal;
use App\Agents\Models\AgentSession;
use App\Agents\TranslatorAgentTextRenderer;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Processes\Commands\AttachOutputWork\AttachOutputWorkCommand;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Enums\ShellDialect;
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
#[AtomicChildren('The output work is attached in the transaction that starts the run.')]
final readonly class StartProcessHandler implements CommandHandler
{
    public function __construct(
        private ShellAdmission $admissions,
        private CurrentSession $session,
        private RequestKey $requestKey,
        private TranslatorAgentTextRenderer $texts,
    ) {}

    /**
     * @return Generator<int, AttachOutputWorkCommand, null, int>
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
        $context = new ExecutionContext(ShellDialect::Bash, $folder, $folder);

        $requestKey = $this->requestKey->requireFor(StartProcessCommand::class);

        $admission = $this->admissions->admit(
            $command->line,
            ShellDialect::Bash,
            $context,
            $requestKey,
        );

        $refusal = $admission->decision;

        if ($refusal instanceof AdmissionRefusal) {
            throw StartProcessRefused::refused($refusal->code->value, $this->texts->render($refusal->reason));
        }

        $run = ProcessRun::findForAnyActor($admission->runId());
        // The run executes its words itself, with no shell, so a line it cannot run that way is refused before it is kept.
        $run->plan->watchedArguments();
        $run->watchIn($session->id, $session->container_id, CarbonImmutable::now());
        $output = ProcessOutput::create($run);
        $output->moveOn(0);

        yield new AttachOutputWorkCommand($run->id, $output->number);

        return $output->number;
    }
}
