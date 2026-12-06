<?php

declare(strict_types=1);

namespace App\Bus\CommandMiddleware;

use App\Access\OwnerAuthorizerProvider;
use App\Actors\Contracts\CurrentActor;
use App\Bus\CommandCall;
use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Exceptions\CrossProjectWrite;
use App\Projects\Contracts\CurrentProject;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Dtos\ProjectSelection;
use App\Projects\Enums\ProjectSelectionType;
use App\Projects\Exceptions\ModelMissing;
use App\Projects\Models\Project;
use App\Projects\ProjectTarget;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Resolver;
use Closure;

/**
 * Refuses a command that writes a project's record outside the sender's selection: one project writes only there,
 * Global only for the owner; All writes any existing project or Global; None writes nothing.
 */
final readonly class GuardCommandProject implements CommandMiddleware
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProjectResolver $project,

        // ----------[ Dependencies ]----------

        private CurrentProject $projects,
        private CurrentActor $actors,
        private OwnerAuthorizerProvider $owners,

    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $command = $call->original();

        if ($command instanceof ProjectTarget) {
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
            $this->project->one($owner->projectId())->resolve();

            return;
        }

        if ($owner->projectId() !== $selection->projectId()) {
            throw CrossProjectWrite::forOwner();
        }
    }

    /**
     * @throws CrossProjectWrite
     */
    private function assertUnassignedWrite(ProjectSelection $selection, ProjectOwner $owner): void
    {
        if (! $selection->isForUnassignedAgent() || ! $owner->isGlobal() || ! $this->actors->hasActor()) {
            throw CrossProjectWrite::forOwner();
        }

        $actor = $this->actors->actor();

        if ($this->actors->authority()->canUseEveryProject()) {
            return;
        }

        $canUseAgentProject = $this->actors->authority()->canUseAgentProject();

        if ($canUseAgentProject && $selection->isForUnassignedAgentId($actor->id)) {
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

        $actor = $this->actors->actor();

        if (! $this->owners->isOwner($actor)) {
            throw CrossProjectWrite::forOwner();
        }
    }
}
