<?php

declare(strict_types=1);

namespace App\Projects\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Events\HostMachineFolderConnected;
use App\Projects\Resources\HostMachineFolderResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * A folder on another computer that its owner linked to the journal by running the folder line there: the project it
 * is, the computer's name and the folder's path on it.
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
     * The reported folder on its computer becomes the project's folder, owned by whoever linked it.
     */
    public static function create(ProjectExportAttempt $attempt, Project $project): self
    {
        $folder = new self();
        $folder->belongTo($attempt->actor());
        $folder->project_id = $project->id;
        $folder->host_machine_name = (string) $attempt->host_machine_name;
        $folder->path = (string) $attempt->reported_path;
        $folder->saveAndAssert();
        $connected = new HostMachineFolderConnected($folder->id, $project->id, CarbonImmutable::now());
        $folder->raise($connected);

        return $folder;
    }

    // ----------[ Queries ]----------

    /**
     * The folders linked from other computers that are not removed, newest first.
     *
     * @return list<self>
     */
    public static function findLinked(): array
    {
        return array_values(self::query()->linked()->latest()->limit(100)->get()->all());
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
}
