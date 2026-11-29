<?php

declare(strict_types=1);

namespace App\Agents\Commands\DispatchAgent;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Commands\CreateAgent\CreateAgentCommand;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Enums\ConversationModeType;
use App\Agents\Exceptions\DispatchRefused;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Projects\Environment;
use App\Models\Projects\ProjectBinding;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Resolvers\ProfileSelections;
use App\Sessions\Enums\StartOriginType;
use App\Values\ModelSelection;
use App\Values\StartRequest;

/**
 * Makes the helper in its workspace and starts it under its parent's session, both in this command, so a refused start
 * makes no helper and no checkout. A helper in another project waits for its owner's approval and makes nothing here.
 */
final readonly class DispatchAgentHandler implements CommandHandler
{
    public function __construct(
        private CurrentActor $actors,
        private ProfileSelections $profiles,
        private ProjectDirectory $directory,
        private CommandBus $commands,
    ) {}

    public function handle(DispatchAgentCommand $command): DispatchReceipt
    {
        $actor = $this->actors->actor();
        $parent = $actor->isAgent() ? Agent::query()->findOrFail($actor->id) : null;

        if ($parent === null || $parent->current_session_id === null) {
            throw DispatchRefused::noParentAgent();
        }

        $profile = $this->profiles->select($command->profile, ModelSelection::fromInput(null), null, null);
        $writes = $profile->base->mayChangeWorkspaceFiles();
        $mode = $command->workspaceMode ?? ($writes ? WorkspaceMode::Worktree : WorkspaceMode::Direct);
        $policy = $profile->startPolicy();

        if ($mode === WorkspaceMode::Direct && $writes && $policy->stopConditions->requiresCleanWorktree()) {
            throw DispatchRefused::cleanWorktreeNeedsIsolation($command->profile->key);
        }

        // An omitted source is the parent's registered source, never the worktree the parent may run in.
        $parentWorkspace = $parent->workspace();
        $sourceType = $command->sourceType ?? $parentWorkspace->sourceType;
        $sourceId = $command->sourceId ?? $parentWorkspace->sourceId;

        if (self::projectOfSource($sourceType, $sourceId) !== $parent->project_id) {
            throw DispatchRefused::approvalNeeded();
        }

        $workspace = $this->directory->workspaceFor($sourceId, $sourceType, $mode);
        $helper = $this->commands->run(
            new CreateAgentCommand($command->name, $command->profile->key, $workspace->projectId, $workspace),
        );

        $receipt = $this->commands->run(new StartAgentCommand(new StartRequest(
            $command->requestId,
            $helper->id,
            $profile->selection,
            StartOriginType::OwnerRequest,
            null,
            $command->work,
            ConversationModeType::New,
            $parent->current_session_id,
            $policy,
            $profile->defaults->defaultDriverType,
        )));

        return new DispatchReceipt(
            $helper->id,
            $receipt->sessionId,
            $workspace->projectId,
            $workspace->environmentId,
            $mode,
            $writes,
        );
    }

    /**
     * The project the source belongs to, read across projects, so a helper of another project is told apart before
     * anything is made.
     */
    private static function projectOfSource(ProjectSourceType $sourceType, string $sourceId): string|null
    {
        return match ($sourceType) {
            ProjectSourceType::Installation => Environment::query()->acrossProjects()->find($sourceId)?->project_id,
            ProjectSourceType::Binding => ProjectBinding::findServingInstall($sourceId)?->project_id,
            ProjectSourceType::Import => null,
        };
    }
}
