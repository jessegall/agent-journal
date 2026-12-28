<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Projects\Events\ProjectFolderAgentCreated;
use Domain\Projects\Models\Concerns\Api\ProjectFolderAgentRelationApi;
use Domain\Projects\Resources\ProjectFolderAgentResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * An agent on the server that works in the linked folder of a project, on the machine of its user.
 *
 * @property string $id
 * @property string $project_id
 * @property string $actor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('project_folder_agents')]
final class ProjectFolderAgent extends ChildModel
{
    use BelongsToOneActor;
    use ProjectFolderAgentRelationApi;

    // ----------[ Constructors ]----------

    /**
     * The agent in the project's linked folder, made only by its project.
     */
    public static function create(Project $project, Actor $actor): self
    {
        $agent = new self();

        $agent->setProject($project);
        $agent->setActor($actor);

        $agent->save();

        $agent->raise(new ProjectFolderAgentCreated($project->id, $project->number, $actor->actorId()));

        return $agent;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectFolderAgentResource
    {
        return ProjectFolderAgentResource::from($this);
    }
}
