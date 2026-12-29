<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Contracts\PrivateRecord;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Data\NextVersionData;
use Domain\Artifacts\Data\RenameArtifactData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Events\ArtifactCreated;
use Domain\Artifacts\Events\ArtifactDeleted;
use Domain\Artifacts\Events\ArtifactEvent;
use Domain\Artifacts\Events\ArtifactPublished;
use Domain\Artifacts\Events\ArtifactRenamed;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Models\Concerns\Api\ArtifactRelationApi;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\Support\ArtifactViewerFilter;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;

/**
 * A design or a report an agent made, private until it is shared. The root of the Artifacts domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $user_id
 * @property int $number
 * @property ArtifactType $type
 * @property string $title
 * @property ClearableOption<string> $summary
 * @property ClearableOption<string> $project_key
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ArtifactVersion> $versions
 * @property-read int|null $versions_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('artifacts')]
#[SequenceNumber('number')]
#[ListedByOwner(isPassedDown: false)]
#[ReloadSignal(ArtifactEvent::class)]
final class Artifact extends RootModel implements PrivateRecord
{
    use ArtifactRelationApi;
    use BelongsToOneActor;
    use MatchesNumber;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['version' => 0];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => ArtifactType::class,
            'summary' => ClearableOption::class,
            'project_key' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new artifact with the next artifact number, without a version yet.
     */
    public static function create(Actor $actor, string $userId, CreateArtifactData $data): self
    {
        $artifact = new self();

        $artifact->setActor($actor);

        $artifact->fillFromData($data);

        $artifact->user_id = $userId;

        $artifact->save();

        $artifact->raise(new ArtifactCreated($artifact->id, $artifact->number, $artifact->actor_id));

        return $artifact;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the artifact another title, and another summary when the data has one.
     */
    public function rename(RenameArtifactData $data): void
    {
        $this->fillFromData($data);
        $this->save();
        $this->raise(new ArtifactRenamed($this->id, $this->number, $this->actor_id));
    }

    /**
     * Moves the artifact one version on, only while it still stands at the one the change is made on; false when it
     * moved meanwhile.
     */
    public function advanceFrom(NextVersionData $data): bool
    {
        $version = $data->basedOn;
        $moved = self::query()->whereKey($this->id)->where('version', $version)->update(['version' => $version + 1]);

        if ($moved !== 1) {
            return false;
        }

        $this->version = $version + 1;

        $this->syncOriginalAttribute('version');

        return true;
    }

    /**
     * Raises that the artifact has a new version.
     */
    public function announceVersion(): void
    {
        $this->raise(new ArtifactPublished($this->id, $this->number, $this->actor_id, $this->version));
    }

    /**
     * Raises that the screens of a version are all made or given up.
     */
    public function announceScreens(ArtifactVersion $version): void
    {
        $this->raise(new ArtifactScreensMade($this->id, $this->number, $this->actor_id, $version->actor_id, $version->id));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new ArtifactDeleted($this->id, $this->number, $this->actor_id));

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * The versions that are still kept.
     *
     * @return HasMany<ArtifactVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ArtifactVersion::class);
    }

    // ----------[ Getters ]----------

    /**
     * The version of the number; none when the artifact has none, or no longer keeps it.
     *
     * @param  int  $number
     * @return Option<ArtifactVersion>
     */
    public function versionNumbered(int $number): Option
    {
        return $this->versions()->numbered($number)->option();
    }

    /**
     * The files of the version by their names; none for a version it does not keep.
     *
     * @param  int  $number
     * @return Collection<string, ArtifactFile>
     */
    public function filesAt(int $number): Collection
    {
        foreach ($this->versionNumbered($number) as $version) {
            return ArtifactFile::query()->forVersion($version->id)->inPartsById()
                ->keyBy(static fn (ArtifactFile $file): string => $file->name->get())
                ->collect();
        }

        return new Collection();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactResource
    {
        return ArtifactResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void
    {
        $query->scopes(['visibleTo' => [$viewer]]);
    }

    /**
     * Limits the artifacts to those the viewer may read.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function visibleTo(Builder $query, Actor $viewer): void
    {
        Container::getInstance()->make(ArtifactViewerFilter::class)->limit($query, $viewer);
    }
}
