<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\NumberedRecord;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectListItemData;
use Domain\Projects\Data\ProjectReaderData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Events\ProjectUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\ProjectRelationApi;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * A codebase the journal works in: its name and the folder it lives in on the host. The root of the Projects domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProjectStorage|null $folderStorage
 * @property-read ProjectLink|null $link
 * @property-read Collection<int, ProjectStorage> $storages
 * @property-read int|null $storages_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> linkedByKeyDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> listable()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingOnLinkCode(string $code)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('projects')]
final class Project extends RootModel implements ActionableRecord, ListedRecord, NumberedRecord, ReadableRecord
{
    use MatchesNumber;
    use MatchesWords;
    use ProjectRelationApi;

    protected const string WORDS_COLUMN = 'name';

    // ----------[ Constructors ]----------

    /**
     * A new project with the next project number.
     */
    public static function create(Actor $actor, CreateProjectData $data): self
    {
        $project = new self();

        $project->fillFromData($data);

        $project->actor_id = $actor->getKey();
        $project->number = NumberAllocator::of(self::class)->next();

        $project->save();

        $project->raise(new ProjectCreated($project->id, $project->number));

        if ($data->folder === '') {
            $project->issueLinkCode();
        } else {
            $project->createStorage(StorageType::Folder, $data->folder);
        }

        return $project;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the project by the given values and raises its update event.
     */
    public function updateWith(UpdateProjectData $data): void
    {
        $this->fillFromData($data);

        $this->save();

        foreach ($data->givenFolder() as $folder) {
            $this->moveFolder($folder);
        }

        $this->raise(new ProjectUpdated($this->id, $this->number));
    }

    /**
     * Keeps what an inspection found of each storage it still has.
     */
    public function recordInspections(RecordStorageInspectionData $data): void
    {
        $storages = $this->allStorages()->keyBy('id');

        foreach ($data->inspections as $inspection) {
            $storage = $storages->get($inspection->storageId);

            if ($storage !== null) {
                $storage->recordInspection($this, $inspection);
            }
        }
    }

    /**
     * Gives the project a link waiting on a new one-time code, or makes the link it has wait on one again.
     */
    public function issueLinkCode(): void
    {
        if (! $this->hasLink()) {
            $this->createLink();

            return;
        }

        $this->getLink()->waitOnNewCode($this);
    }

    /**
     * Links the project to the folder its link script reported.
     */
    public function linkFolder(UpdateProjectLinkData $data): void
    {
        $this->assertHasLink();

        $link = $this->getLink();

        $link->updateWith($this, $data);

        if (! $this->hasFolderStorage()) {
            $storage = $this->createStorage(StorageType::Folder, $data->folder);

            $this->name = basename($storage->location);

            $this->save();

            $this->raise(new ProjectUpdated($this->id, $this->number));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new ProjectDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the project's folder is linked.
     */
    public function isLinked(): bool
    {
        return $this->linkStatus()->filter(self::isLinkedStatus(...))->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * Where the project's folder is; none while it waits for one.
     *
     * @return Option<string>
     */
    public function folderLocation(): Option
    {
        return Option::fromValue($this->folderStorage?->location);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectResource
    {
        return ProjectResource::from($this);
    }

    /**
     * The project with its folder, and the line that links a folder of the user's machine while its link waits, or the
     * folder it is linked to.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return ProjectReaderData::from($this);
    }

    /**
     * The line the user runs in a folder to link it; none once no code waits.
     *
     * @return Option<string>
     */
    public function linkCommandLine(): Option
    {
        return $this->linkCommand();
    }

    /**
     * When the waiting link code stops working, as an ISO 8601 time; none once no code waits.
     *
     * @return Option<string>
     */
    public function linkCodeExpiry(): Option
    {
        return $this->findLink()->filter(self::isWaiting(...))->map(self::expiryOf(...));
    }

    /**
     * The project's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ProjectActionsData::from($this);
    }

    /**
     * The project as an item of the projects list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ProjectListItemData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a folder for a project that never made a link line.
     */
    private function assertHasLink(): void
    {
        if (! $this->hasLink()) {
            throw ProjectRefused::linkCodeRefused();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Points the project to another folder; the one it has already changes nothing.
     */
    private function moveFolder(string $folder): void
    {
        $storage = $this->findFolderStorage();

        if ($storage->isEmpty()) {
            $this->createStorage(StorageType::Folder, $folder);

            return;
        }

        $isMoved = $storage->get()->location !== $folder;

        if ($isMoved) {
            $storage->get()->moveTo($this, $folder);
        }
    }

    /**
     * The line the user runs in a folder to link it, while the project's link waits on its code.
     *
     * @return Option<string>
     */
    public function linkCommand(): Option
    {
        return $this->findLink()->flatMap(self::codeOf(...))->map(self::linkCommandFor(...));
    }

    /**
     * Where the project's link stands; none while the project has no link.
     *
     * @return Option<ProjectLinkStatus>
     */
    public function linkStatus(): Option
    {
        return $this->findLink()->map(self::statusOf(...));
    }

    /**
     * The status of a link.
     */
    private static function statusOf(ProjectLink $link): ProjectLinkStatus
    {
        return $link->status;
    }

    /**
     * The folder the project is linked to, once it is.
     *
     * @return Option<string>
     */
    public function linkedFolder(): Option
    {
        return $this->findLink()->flatMap(self::folderOf(...));
    }

    /**
     * Whether a link status is linked.
     */
    private static function isLinkedStatus(ProjectLinkStatus $status): bool
    {
        return $status === ProjectLinkStatus::Linked;
    }

    /**
     * Whether a link still waits on its code.
     */
    private static function isWaiting(ProjectLink $link): bool
    {
        return $link->isWaitingOnCode();
    }

    /**
     * The time a link's code stops working.
     */
    private static function expiryOf(ProjectLink $link): string
    {
        return $link->code_expires_at->toIso8601String();
    }

    /**
     * The code a link waits on.
     *
     * @return Option<string>
     */
    private static function codeOf(ProjectLink $link): Option
    {
        return $link->oneTimeCode();
    }

    /**
     * The folder a link holds.
     *
     * @return Option<string>
     */
    private static function folderOf(ProjectLink $link): Option
    {
        return $link->folder;
    }

    /**
     * The line the user runs in a folder to link it to the project, with the link's code.
     */
    private static function linkCommandFor(string $code): string
    {
        return 'curl -fsSL "'.route('projects.link-script', $code).'" | sh';
    }

    /**
     * The project's link to a folder on the user's machine, when it has one.
     *
     * @return HasOne<ProjectLink, $this>
     */
    public function link(): HasOne
    {
        return $this->hasOne(ProjectLink::class, 'project_id');
    }

    /**
     * Every folder and volume that holds files of the project, the first made first.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function storages(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')->orderBy('id');
    }

    /**
     * The project's own folder.
     *
     * @return HasOne<ProjectStorage, $this>
     */
    public function folderStorage(): HasOne
    {
        return $this->hasOne(ProjectStorage::class, 'project_id')->where('type', StorageType::Folder);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the project whose linked folder holds the key of the digest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function linkedByKeyDigest(Builder $query, string $digest): void
    {
        $query->whereHas('link', static function (Builder $link) use ($digest): void {
            $link->where('status', ProjectLinkStatus::Linked)->where('key_digest', $digest);
        });
    }

    /**
     * Keeps the project whose link waits on the code, while that code has not run out.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingOnLinkCode(Builder $query, string $code): void
    {
        $digest = ProjectLink::digestOf($code);

        $query->whereHas('link', static function (Builder $link) use ($digest): void {
            $link->where('status', ProjectLinkStatus::Waiting)
                ->where('code_digest', $digest)
                ->where('code_expires_at', '>', now());
        });
    }

    /**
     * Loads what each project's item shows beside its name: its folder and where its link stands.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function listable(Builder $query): void
    {
        $query->with(['link', 'folderStorage']);
    }
}
