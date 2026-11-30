<?php

declare(strict_types=1);

namespace App\Agents\Commands\DispatchAgent;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Commands\DispatchAgent\Support\DispatchPending;
use App\Agents\Contracts\DispatchAnswer;
use App\Agents\Exceptions\DispatchRefused;
use App\Agents\SubagentDispatcher;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentDispatchRequest;
use App\Models\Agents\AgentSession;
use App\Models\Projects\Environment;
use App\Models\Projects\ProjectBinding;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Resolvers\ProfileSelections;

/**
 * Makes the subagent in its workspace and starts it under its parent's session, both in this command, so a refused start
 * makes no subagent and no checkout. A subagent in another project is kept as a request for its owner, and nothing else is
 * made until the owner approves it.
 */
final readonly class DispatchAgentHandler implements CommandHandler
{
    public function __construct(
        private CurrentActor $actors,
        private ProfileSelections $profiles,
        private ProjectDirectory $directory,
        private SubagentDispatcher $subagentDispatcher,
    ) {}

    public function handle(DispatchAgentCommand $command): DispatchAnswer
    {
        $actor = $this->actors->actor();

        if (! $actor->isAgent()) {
            throw DispatchRefused::noParentAgent();
        }

        $parent = Agent::query()->findOrFail($actor->id);

        if ($parent->current_session_id === null) {
            throw DispatchRefused::noParentAgent();
        }

        $session = AgentSession::query()->findOrFail($parent->current_session_id);
        $profile = $this->profiles->selectForSubagent($command->profile, $session->selection->driver);
        $writes = $profile->base->canChangeWorkspaceFiles();
        $mode = $command->workspaceMode ?? ($writes ? WorkspaceMode::Worktree : WorkspaceMode::Direct);
        $policy = $profile->startPolicy();
        $mustFinishClean = $policy->stopConditions->requiresCleanWorktree();

        if ($mode === WorkspaceMode::Direct && $writes && $mustFinishClean) {
            throw DispatchRefused::cleanWorktreeNeedsIsolation($command->profile->key);
        }

        // An omitted source is the parent's registered source, never the worktree the parent may run in.
        $parentWorkspace = $parent->currentWorkspace();

        if (($command->sourceType === null || $command->sourceId === null) && $parentWorkspace->isEmpty()) {
            throw DispatchRefused::noSourceWithoutProject();
        }

        $sourceType = $command->sourceType ?? $parentWorkspace->get()->sourceType;
        $sourceId = $command->sourceId ?? $parentWorkspace->get()->sourceId;

        $targetProject = self::projectOfSource($sourceType, $sourceId);

        if ($targetProject === null) {
            throw DispatchRefused::approvalNeeded();
        }

        // A subagent of another project waits for its owner, who approves exactly this request; the parent cannot.
        $parentOwner = $parent->projectOwner();

        if ($targetProject !== $parentOwner->key()) {
            $request = AgentDispatchRequest::create(
                $parent,
                $parent->current_session_id,
                $targetProject,
                $sourceType,
                $sourceId,
                $mode,
                $command->profile->key,
                $command->name,
                $command->work,
                $command->startId(),
            );

            return new DispatchPending($request->id, $request->digest, $parentOwner);
        }

        return $this->subagentDispatcher->start(
            $parent->current_session_id,
            $command->profile,
            $this->directory->workspaceFor($sourceId, $sourceType, $mode),
            $command->name,
            $command->work,
            $command->startId(),
        );
    }

    /**
     * The project the source belongs to, read across projects, so a subagent of another project is told apart before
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
