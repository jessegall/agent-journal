<?php

declare(strict_types=1);

namespace App\Agents\Commands\SwitchAgentProject;

use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Values\ProjectSwitched;
use App\Bus\Contracts\CommandHandler;
use App\Contracts\Work\StackTransactionRunner;
use App\Hosts\Protocol\HostInstructions;
use App\Hosts\Protocol\Payloads\HostSelectFolderPlanPayload;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Hosts\HostProcess;
use App\Models\Projects\Project;
use App\Sessions\Contracts\CurrentSession;
use App\Sessions\Contracts\SessionPolicyReader;
use App\States\AgentStacks;
use App\States\ProjectFolderState;
use App\States\StartPayloads\ProjectFolderStart;
use App\States\States;
use App\Values\HostInstructionSource;
use App\Values\StackTarget;

/**
 * Moves the calling agent to the project it chose; choosing the project it already works in changes nothing.
 */
final readonly class SwitchAgentProjectHandler implements CommandHandler
{
    public function __construct(
        private CurrentSession $session,
        private SessionPolicyReader $policies,
        private HostInstructions $instructions,
        private AgentStacks $stacks,
        private States $states,
        private StackTransactionRunner $transactions,
    ) {}

    /**
     * @throws AgentProjectChangeRefused
     */
    public function handle(SwitchAgentProjectCommand $command): ProjectSwitched
    {
        $agent = Agent::query()->lockForUpdate()->findOrFail($command->dispatchedBy()->id);

        $grant = AgentProjectGrant::findOneOfAgentIn($agent->id, $command->projectId)
            ?? throw AgentProjectChangeRefused::notGranted($agent->name);

        if ($agent->current_grant_id !== $grant->id) {
            $agent->assertRevisionSeen($command->seenRevision);
            $agent->assignWorkspace($grant);
            $this->repointWorkspace($agent->id, $grant->project_id, $agent->project_revision);
        }

        return ProjectSwitched::of(Project::findForId($grant->project_id), $agent->project_revision);
    }

    /**
     * Points the calling session's container /workspace at the project's folder its start mounted, or its scratch
     * folder; a session with no container of its own has no link to move.
     */
    private function repointWorkspace(string $agentId, string $projectId, int $revision): void
    {
        $sessionId = $this->session->sessionId();
        $process = HostProcess::findNewestOfSession($sessionId);

        if ($process === null || ! $this->policies->isFrozenFor($sessionId)
            || ! $this->policies->policyFor($sessionId)->runsInOwnContainer()) {
            return;
        }

        $folder = $this->policies->policyFor($sessionId)->execution->folderOf($projectId);

        $this->instructions->selectFolder(
            $process->id,
            HostInstructionSource::keyed("select-folder:{$sessionId}:{$revision}"),
            HostSelectFolderPlanPayload::from(['folder' => $folder]),
        );

        // The agent is told its new folder on its next hook; its driver may still report the folder it started in.
        $target = new StackTarget($agentId, $sessionId);

        $this->transactions->run(fn () => $this->stacks->push(
            $target,
            $this->states->makeAs(ProjectFolderState::class, new ProjectFolderStart($target, $folder)),
        ));
    }
}
