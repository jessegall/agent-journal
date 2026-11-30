<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\ShellAdmission;
use App\Access\Values\BridgeReservation;
use App\Agents\Drivers\Capabilities\DriverCapabilities;
use App\CommandRules\Enums\AdmissionRefusalCode;
use App\Exceptions\StackTargetRefused;
use App\Hooks\Contracts\HookDecider;
use App\Sessions\Contracts\RuntimeResolver;
use App\Sessions\Contracts\SessionPolicyReader;
use App\States\AgentStack;
use App\States\HookAnswer;
use App\States\StackAccess;
use App\Support\Decisions\Decision;
use App\Support\Inputs\ShellCommandRequested;
use App\Values\AdmissionRefusal;
use App\Values\AgentText;
use App\Values\ExecutionContext;

/**
 * Core's admission of a shell line the frames let through: a refused line is denied, an admitted one reaches the agent
 * as the supervised runner's line, and a driver that cannot take a rewrite or a session with no runtime is refused. The
 * hook id is the request key, so a repeated delivery is answered by its replay.
 */
final readonly class HookShellAdmission implements HookDecider
{
    public function __construct(
        private ShellAdmission $admission,
        private RuntimeResolver $runtimes,
        private StackAccess $access,
        private SessionPolicyReader $policies,
    ) {}

    public function admit(
        ShellCommandRequested $input,
        HookAnswer $answer,
        AgentStack $stackBefore,
        DriverCapabilities $capabilities,
    ): HookAnswer {
        if ($answer->isRefused()) {
            return $answer;
        }

        $isContained = $this->runsInItsOwnContainer();

        try {
            $folder = $this->runtimes->folderOf($this->access->target()->sessionId);
        } catch (StackTargetRefused) {
            $limit = AgentText::of('core.shell.no_runtime');

            return $answer->replacedBy($this, $this->runnerUnavailable($limit), $stackBefore);
        }

        if ($isContained) {
            return $this->judgedInContainer($input, $answer, $stackBefore, $folder);
        }

        return $this->admitted($input, $answer, $stackBefore, $folder);
    }

    /**
     * The same rules judge the line as anywhere: a refused line is refused on the stack from before the walk, and an
     * allowed one runs in the container as the frames answered, since no supervised runner reaches into it.
     */
    private function judgedInContainer(
        ShellCommandRequested $input,
        HookAnswer $answer,
        AgentStack $stackBefore,
        string $folder,
    ): HookAnswer {
        $dialect = $input->command->dialect;
        $line = $answer->isRewrite() ? $answer->decision->replacementLine() : $input->command->source;
        $refusal = $this->admission->judge($line, $dialect, new ExecutionContext($dialect, $folder, $folder));

        if ($refusal === null) {
            return $answer;
        }

        return $answer->replacedBy($this, Decision::deny($refusal->message()), $stackBefore);
    }

    private function runsInItsOwnContainer(): bool
    {
        $sessionId = $this->access->target()->sessionId;

        return $this->policies->isFrozenFor($sessionId)
            && $this->policies->policyFor($sessionId)->runsInOwnContainer();
    }

    private function admitted(
        ShellCommandRequested $input,
        HookAnswer $answer,
        AgentStack $stackBefore,
        string $folder,
    ): HookAnswer {
        $dialect = $input->command->dialect;
        $line = $answer->isRewrite() ? $answer->decision->replacementLine() : $input->command->source;
        $context = new ExecutionContext($dialect, $this->workingFolderIn($folder, $input->workFolder), $folder);
        $admission = $this->admission->admit($line, $dialect, $context, $input->hook->hookId);
        $refusal = $admission->decision;

        if ($refusal instanceof AdmissionRefusal) {
            return $answer->replacedBy($this, Decision::deny($refusal->message()), $stackBefore);
        }

        // The driver runs its own line; the bridge's shell claims this reservation and runs only the admitted plan.
        $reservation = new BridgeReservation(
            $admission->runId(),
            $input->command->source,
            $context->workingFolder,
            $dialect->value,
            $input->hook->hookId,
        );

        return $answer->replacedBy($this, Decision::allow(), $answer->stack)->withReservation($reservation);
    }

    /**
     * The folder the driver runs the line in when it lies in the session's workspace, so a script in a subfolder binds
     * to that subfolder's definition; the workspace itself when the driver names a folder outside it or none.
     */
    private function workingFolderIn(string $workspace, string $driverFolder): string
    {
        $root = rtrim($workspace, '/');

        if ($driverFolder === $root || str_starts_with($driverFolder, "{$root}/")) {
            return $driverFolder;
        }

        return $workspace;
    }

    /**
     * The refusal of a line no runner can take here, with the limit that says why.
     */
    private function runnerUnavailable(AgentText $limit): Decision
    {
        return Decision::deny(AgentText::of('core.shell.runner_unavailable', [
            'code' => AdmissionRefusalCode::RunnerUnavailable->value,
            'limit' => $limit,
        ]));
    }
}
