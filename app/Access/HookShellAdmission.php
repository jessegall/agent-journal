<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\ShellAdmission;
use App\Access\Values\BridgeReservation;
use App\Agents\Drivers\Capabilities\DriverCapabilities;
use App\CommandRules\Enums\AdmissionRefusalCode;
use App\Exceptions\StackTargetRefused;
use App\Hooks\Contracts\HookDecider;
use App\Models\Agents\Agent;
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
 * as the supervised runner's line, and a driver that cannot take a rewrite or a session with no runtime is refused. An
 * agent placed on the machine runs its lines itself, as its owner chose. The hook id is the request key.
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

        // An agent on the machine has the machine's command line: its driver runs the line, kept in the hook's record.
        if (Agent::isPlacedOnMachine($this->access->target()->agentId)) {
            return $answer->replacedBy($this, Decision::allow(), $answer->stack);
        }

        $isContained = $this->runsInItsOwnContainer();

        try {
            $folder = $this->runtimes->folderOf($this->access->target()->sessionId);
        } catch (StackTargetRefused) {
            $limit = AgentText::of('core.shell.no_runtime');

            return $answer->replacedBy($this, $this->runnerUnavailable($limit), $stackBefore);
        }

        // A contained session's lines run in the folder of the project its agent works in now, when its start mounted
        // it; the driver may still report the folder it started in.
        $target = $this->access->target();

        $workspace = $isContained ? $this->policies->policyFor($target->sessionId)
            ->execution->folderOf(Agent::resolveProjectOf($target->agentId)) : $folder;

        return $this->admitted($input, $answer, $stackBefore, $workspace);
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
        $reservation = BridgeReservation::from([
            'admissionId' => $admission->runId(),
            'command' => $input->command->source,
            'workingFolder' => $input->workFolder,
            'dialect' => $dialect->value,
            'callId' => $input->hook->hookId,
        ]);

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
