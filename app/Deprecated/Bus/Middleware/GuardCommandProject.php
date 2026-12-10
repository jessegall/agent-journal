<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\Exceptions\CrossProjectWrite;
use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Projects\Enums\ProjectSelectionType;
use App\Deprecated\Projects\Exceptions\ModelMissing;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\ProjectTarget;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use Closure;

/**
 * Refuses a command that writes a project's record outside the sender's selection: one project writes only there,
 * Global only for the owner; All writes any existing project or Global; None writes nothing.
 *
 * @deprecated
 */
final readonly class GuardCommandProject implements CommandMiddleware
{
    public function __construct(

        private CurrentProject $projects,
        private CurrentActor $actors,

    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $command = $call->original();

        if ($this->isProjectTarget($command)) {
            $this->assertWritable($this->projects->selection(), $command->owner());
        }

        return $next($call);
    }

    /**
     * @throws CrossProjectWrite
     * @throws ModelMissing when the owner names a project that does not exist
     */
    private function assertWritable(ProjectSelection $selection, ProjectOwner $owner): void
    {
        if ($selection->type === ProjectSelectionType::None) {
            $this->assertUnassignedWrite($selection, $owner);

            return;
        }

        if ($owner->isGlobal()) {
            $this->assertGlobalWritable($selection);

            return;
        }

        if ($selection->type === ProjectSelectionType::All) {
            $this->assertProjectExists($owner);

            return;
        }

        if ($this->namesDifferentProject($owner, $selection)) {
            throw CrossProjectWrite::forOwner();
        }
    }

    /**
     * @throws ModelMissing when the owner names a project that does not exist
     */
    private function assertProjectExists(ProjectOwner $owner): void
    {
        $projectId = $owner->projectId();

        if (! ProjectResolver::one($projectId)->exists()) {
            throw ModelMissing::for(Project::class, $projectId);
        }
    }

    /**
     * @throws CrossProjectWrite
     */
    private function assertUnassignedWrite(ProjectSelection $selection, ProjectOwner $owner): void
    {
        if ($this->needsNoAgentProjectValidation($selection, $owner)) {
            throw CrossProjectWrite::forOwner();
        }

        $actor = $this->actors->actor();

        if ($this->actors->authority()->canUseEveryProject()) {
            return;
        }

        $canUseAgentProject = $this->actors->authority()->canUseAgentProject();

        if ($this->isUnassignedAgentProject($canUseAgentProject, $selection, $actor)) {
            return;
        }

        throw CrossProjectWrite::forOwner();
    }

    /**
     * @throws CrossProjectWrite
     */
    private function assertGlobalWritable(ProjectSelection $selection): void
    {
        if ($selection->type === ProjectSelectionType::All) {
            return;
        }

        if (! $this->actors->authority()->isOwner()) {
            throw CrossProjectWrite::forOwner();
        }
    }

    /** @phpstan-assert-if-true ProjectTarget $command */
    private function isProjectTarget(mixed $command): bool
    {
        return $command instanceof ProjectTarget;
    }

    private function namesDifferentProject(
        ProjectOwner $owner,
        ProjectSelection $selection,
    ): bool {
        return $owner->projectId() !== $selection->projectId();
    }

    private function needsNoAgentProjectValidation(
        ProjectSelection $selection,
        ProjectOwner $owner,
    ): bool {
        return ! $selection->isForUnassignedAgent() || ! $owner->isGlobal() || ! $this->actors->hasActor();
    }

    private function isUnassignedAgentProject(
        bool $canUseAgentProject,
        ProjectSelection $selection,
        ActorReference $actor,
    ): bool {
        return $canUseAgentProject && $selection->isForUnassignedAgentId($actor->id);
    }
}
