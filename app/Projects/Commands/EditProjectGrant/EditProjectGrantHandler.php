<?php

declare(strict_types=1);

namespace App\Projects\Commands\EditProjectGrant;

use App\Agents\AgentCreation;
use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentProjectGrant;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Events\ProjectAccessChangeRequested;
use App\Projects\Exceptions\ModelMissing;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\ProjectService;

/**
 * Sets the agent's access to the project once every holder let the change pass: off revokes its grant, read only
 * grants the verified folder, and an agent with no project works in it from then on.
 */
final readonly class EditProjectGrantHandler implements CommandHandler
{
    public function __construct(private ProjectService $projects) {}

    public function handle(EditProjectGrantCommand $command): void
    {
        $folder = ProjectFolder::findReadyOfProject($command->projectId)
            ?? throw ProjectFolderRefused::notReady($command->projectId);

        if ($command->access === ProjectAccessSetting::Writable && ! $folder->allows_direct_write) {
            throw ProjectFolderRefused::writesNotOffered((string) $folder->write_diagnostic);
        }

        if ($command->mode === WorkspaceMode::Worktree && ! $folder->allows_worktrees) {
            throw ProjectFolderRefused::worktreesNotOffered((string) $folder->worktree_diagnostic);
        }

        $agent = Agent::findWithId($command->agentId)->getOrThrow(ModelMissing::for(Agent::class, $command->agentId));
        $grant = AgentProjectGrant::findOneOfAgentIn($agent->id, $command->projectId);

        $isSameMode = $grant === null || $grant->workspace->mode === $command->mode;

        if (ProjectAccessSetting::ofGrant($grant) === $command->access && $isSameMode) {
            return;
        }

        $this->projects->ask(new ProjectAccessChangeRequested($command->projectId, $agent->id, $command->access));

        if ($command->access === ProjectAccessSetting::Off) {
            $grant?->revoke();

            return;
        }

        AgentCreation::grant($agent, $folder->resolveWorkspace($command->mode), $command->access->grantedAccess());
    }
}
