<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use Domain\Plugins\Models\Concerns\Api\FindingTaskRelationApi;
use Domain\Plugins\Resources\FindingTaskResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A task that was made of findings in a project, with the files it is about. The task is the Tasks domain's, named here
 * by its id.
 *
 * @property string $id
 * @property string $plugin_id
 * @property string $project_id
 * @property string $task_id
 * @property list<string> $paths
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Plugin $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('plugin_finding_tasks')]
final class FindingTask extends ChildModel
{
    use FindingTaskRelationApi;

    /**
     * @column paths list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['paths' => 'array'];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps that the task is about the files with findings of the run.
     *
     * @param  PluginCheckRun  $run
     * @param  string  $taskId
     * @param  list<string>  $paths
     * @return self
     */
    public static function createFor(PluginCheckRun $run, string $taskId, array $paths): self
    {
        $made = new self();

        $made->plugin_id = $run->plugin_id;
        $made->project_id = $run->project_id;
        $made->task_id = $taskId;
        $made->paths = $paths;

        $made->save();

        return $made;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Plugin, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plugin::class, 'plugin_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): FindingTaskResource
    {
        return FindingTaskResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the tasks for the project, the newest first.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function newestOfProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId)->latest('id');
    }

    /**
     * Keeps the tasks of the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }
}
