<?php

declare(strict_types=1);

namespace App\Projects\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Events\HostMachineFolderConnected;
use App\Projects\Events\HostMachineFolderRemoved;
use App\Projects\Resources\HostMachineFolderResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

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
 * @property string|null $key_digest
 * @property CarbonImmutable|null $removed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class HostMachineFolder extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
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

    // ----------[ Internals ]----------

    private function prepare(ProjectExportAttempt $attempt, Project $project): void
    {
        $this->belongTo($attempt->actor());
        $this->project_id = $project->id;
        $this->host_machine_name = (string) $attempt->host_machine_name;
        $this->path = (string) $attempt->reported_path;
        $this->key_digest = $attempt->folder_key_digest;
    }

    // ----------[ Queries ]----------

    /**
     * The folders linked from other machines that are not removed, newest first.
     *
     * @return list<self>
     */
    public static function findLinked(): array
    {
        return array_values(self::query()->linked()->newestFirst()->limit(100)->get()->all());
    }

    /**
     * The project's linked folder on another machine, locked for its removal; none for a project with no such folder.
     */
    public static function findLockedLinkedOfProject(string $projectId): self|null
    {
        return self::query()->acrossActors()->linked()->ofProject($projectId)->lockForUpdate()->first();
    }

    /**
     * The linked folder with the id; none for a removed one.
     *
     * @return Option<self>
     */
    public static function findLinkedWithId(string $id): Option
    {
        $folder = self::query()->acrossActors()->linked()->whereKey($id)->first();

        return Option::fromValue($folder);
    }

    /**
     * The linked folder whose folder key has the digest; none for an unknown key or a removed folder.
     */
    public static function findLinkedByKeyDigest(string $digest): self|null
    {
        return self::query()->acrossActors()->linked()->withKeyDigest($digest)->first();
    }

    /**
     * The project's folder linked from another machine; none for a project with no such folder, or a removed one.
     */
    public static function findLinkedOfProject(string $projectId): self|null
    {
        return self::query()->acrossActors()->linked()->ofProject($projectId)->first();
    }

    public function asResource(): HostMachineFolderResource
    {
        return HostMachineFolderResource::from($this);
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProject(Builder $query, string $projectId): void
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
}
