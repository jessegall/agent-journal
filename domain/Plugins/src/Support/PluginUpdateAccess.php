<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Illuminate\Container\Attributes\Scoped;

/**
 * Says who may compare and apply an update of a project's plugin: an owner of the journal always, and the owner of the
 * project once allowed, only within the permissions and file patterns the project holds.
 */
#[Scoped]
final readonly class PluginUpdateAccess
{
    public function __construct(private ProjectsApi $projects, private JournalOwners $owners) {}

    /**
     * Whether the actor may read the project's comparisons and change its settings.
     */
    public function mayManage(Actor $actor, ProjectPlugin $choice): bool
    {
        return $this->owners->includes($actor) || $this->isAllowedManager($actor, $choice);
    }

    /**
     * Refuses an actor who may not read the project's comparisons or change its settings.
     */
    public function assertMayManage(Actor $actor, ProjectPlugin $choice): void
    {
        if (! $this->mayManage($actor, $choice)) {
            throw PluginRefused::notManager();
        }
    }

    /**
     * Refuses an actor who may not move the project to the release; an allowed owner of the project only within the
     * access it holds.
     */
    public function assertMayApply(Actor $actor, ProjectPlugin $choice, PluginRelease $release): void
    {
        if ($this->owners->includes($actor)) {
            return;
        }

        $this->assertMayManage($actor, $choice);

        if ($choice->comparisonWith($release)->isGrantExpanded()) {
            throw PluginRefused::grantExpanded();
        }
    }

    /**
     * Whether the actor owns the project and the journal's owner lets that owner update its plugin.
     */
    private function isAllowedManager(Actor $actor, ProjectPlugin $choice): bool
    {
        $actorId = $actor->actorId();

        $ownsProject = $this->projects->findById($choice->project_id)
            ->filter(static fn (ProjectContract $project): bool => $project->actorId === $actorId)
            ->isDefined();

        return $choice->managers_may_update && $ownsProject;
    }
}
