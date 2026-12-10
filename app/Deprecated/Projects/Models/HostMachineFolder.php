<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\BelongsToOneActor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Projects\Events\HostMachineFolderConnected;
use App\Deprecated\Projects\Events\HostMachineFolderRemoved;
use App\Deprecated\Projects\Models\Concerns\Api\HostMachineFolderRelationApi;
use App\Deprecated\Projects\Resources\HostMachineFolderResource;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Projects\Models\Project;

/**
 * A folder on another machine that its owner linked to the journal by running the folder line there: the project it
 * is, the machine's name and the folder's path on it.
 *
 * @property string $id
 * @property string $project_id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $host_machine_name
 * @property string $path
 * @property CarbonImmutable|null $removed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $key_digest
 * @property-read Project $project
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, ProjectExportAttempt> $reportingAttempts
 * @property-read int|null $reporting_attempts_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class HostMachineFolder extends JournalModel
{
    use BelongsToOneActor;
    use HostMachineFolderRelationApi;
    use Linkable;

    protected function casts(): array
    {
        return [
            'removed_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The reported folder on its machine becomes the project's folder, owned by whoever linked it.
     */
    public static function create(ProjectExportAttempt $attempt, Project $project): self
    {
        $folder = new self();
        $folder->prepare($attempt, $project);
        $folder->saveAndAssert();
        $connected = new HostMachineFolderConnected($folder->id, $project->id, CarbonImmutable::now());
        $folder->raise($connected);

        return $folder;
    }

    // ----------[ Mutations ]----------

    /**
     * The owner disconnected the project: the journal no longer lists the folder, which stays on its machine.
     */
    public function remove(): void
    {
        if ($this->removed_at !== null) {
            return;
        }

        $this->removed_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new HostMachineFolderRemoved($this->id, $this->project_id, $this->removed_at));
    }

    // ----------[ Getters ]----------

    public function asResource(): HostMachineFolderResource
    {
        return HostMachineFolderResource::from($this);
    }

    // ----------[ Internals ]----------

    private function prepare(ProjectExportAttempt $attempt, Project $project): void
    {
        $this->belongTo($attempt->actor());
        $this->project_id = $project->id;
        $this->host_machine_name = (string) $attempt->host_machine_name;
        $this->path = (string) $attempt->reported_path;
        $this->key_digest = $attempt->folder_key_digest;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function linked(Builder $query): void
    {
        $query->whereNull('removed_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withKeyDigest(Builder $query, string $digest): void
    {
        $query->where('key_digest', $digest);
    }

    /**
     * The linked folders of every actor.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function linkedOfAnyActor(Builder $query): void
    {
        $query->acrossActors()->linked();
    }

    /**
     * The linked folder, of any actor, whose folder key has the digest the export attempt reported.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function linkedByKeyOfAttempt(Builder $query, string $attemptId): void
    {
        $query->acrossActors()->linked()->whereRelation('reportingAttempts', 'id', $attemptId);
    }

    /**
     * The export attempts that reported this folder's key.
     *
     * @return HasMany<ProjectExportAttempt, $this>
     */
    public function reportingAttempts(): HasMany
    {
        return $this->hasMany(ProjectExportAttempt::class, 'folder_key_digest', 'key_digest');
    }

    /**
     * The linked folder, of any actor, whose folder key has the digest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function linkedByKeyDigest(Builder $query, string $digest): void
    {
        $query->acrossActors()->linked()->withKeyDigest($digest);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function removedProjectIds(Builder $query): void
    {
        $query->select('project_id')->whereNotNull('removed_at');
    }

    /**
     * The project the record belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
