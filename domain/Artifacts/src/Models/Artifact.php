<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\UserActorType;
use App\Engine\Actors\UserPermissions;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Contracts\ViewerOnlyRecord;
use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\Artifacts\Data\ArtifactActionsData;
use Domain\Artifacts\Data\ArtifactListItemData;
use Domain\Artifacts\Data\ArtifactTieData;
use Domain\Artifacts\Data\BrokenScreensData;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Data\KeptVersionsData;
use Domain\Artifacts\Data\NextVersionData;
use Domain\Artifacts\Data\RenameArtifactData;
use Domain\Artifacts\Dto\InProgressMark;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Events\ArtifactCreated;
use Domain\Artifacts\Events\ArtifactDeleted;
use Domain\Artifacts\Events\ArtifactEvent;
use Domain\Artifacts\Events\ArtifactLeftBroken;
use Domain\Artifacts\Events\ArtifactProgressEnded;
use Domain\Artifacts\Events\ArtifactPublished;
use Domain\Artifacts\Events\ArtifactRenamed;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Events\ArtifactScreensRemade;
use Domain\Artifacts\Events\ArtifactScreenTriedAgain;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Concerns\Api\ArtifactRelationApi;
use Domain\Artifacts\Models\Concerns\HasSystemTie;
use Domain\Artifacts\Policies\ArtifactPolicy;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\Support\ArtifactViewerFilter;
use Domain\Comments\Attributes\TakesComments;
use Domain\Tags\Attributes\TakesTags;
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
 * @implements ApiRecordProvider<ArtifactResource>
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
 * @property bool $holds_chat_file
 * @property string|null $system_artifact_id
 * @property int|null $system_version
 * @property ClearableOption<string> $in_progress_actor_id
 * @property list<string> $in_progress_screens
 * @property Carbon|null $in_progress_until
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ArtifactVersion> $versions
 * @property-read int|null $versions_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forType(\Domain\Artifacts\Enums\ArtifactType $type)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inProgress()
 * @method static \App\Engine\Domains\ModelQuery<static> inProgressBy(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[TakesComments]
#[Table('artifacts')]
#[SequenceNumber('number')]
#[Searchable('title', 'summary')]
#[ListedByOwner(isPassedDown: false)]
#[ReloadSignal(ArtifactEvent::class)]
#[FoundAs(Icon::Layers, 'artifacts.search.artifact')]
#[TakesTags('artifacts.index', 'artifacts.navigation.label', 'artifacts.landing.count')]
#[WrittenBy]
final class Artifact extends RootModel implements
    ActionableRecord,
    AddressedRecord,
    ApiRecordProvider,
    ListedRecord,
    SearchableRecord,
    ViewerOnlyRecord
{
    use ArtifactRelationApi;
    use BelongsToOneActor;
    use HasSystemTie;
    use MatchesNumber;
    use MatchesWords;

    protected const string WORDS_COLUMN = 'title';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'version' => 0,
        'holds_chat_file' => false,
        'in_progress_screens' => '[]',
    ];

    /**
     * {@inheritDoc}
     *
     * @column in_progress_screens list<string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => ArtifactType::class,
            'holds_chat_file' => 'boolean',
            'summary' => ClearableOption::class,
            'project_key' => ClearableOption::class,
            'in_progress_actor_id' => ClearableOption::class,
            'in_progress_screens' => 'array',
            'in_progress_until' => 'datetime',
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

        self::assertMayBeMadeBy($actor, $data);

        $artifact->user_id = $userId;

        $artifact->save();

        $artifact->raise(new ArtifactCreated($artifact->id, $artifact->number, $artifact->actor_id));

        return $artifact;
    }

    // ----------[ Mutations ]----------

    /**
     * Ties the artifact to the version of the design system it is made with, for as long as it is there.
     */
    public function tieTo(self $system, ArtifactTieData $data): void
    {
        $this->setAttribute('system_artifact_id', $system->id);
        $this->setAttribute('system_version', $data->version);

        $this->save();
    }

    /**
     * Draws the artifact without a design system from here on.
     */
    public function untie(): void
    {
        $this->setAttribute('system_artifact_id', null);
        $this->setAttribute('system_version', null);

        $this->save();
    }

    /**
     * Draws the artifact again with what the earlier version was drawn with.
     */
    public function tieAs(ArtifactVersion $drawn): void
    {
        $this->setAttribute('system_artifact_id', $drawn->getAttribute('system_artifact_id'));
        $this->setAttribute('system_version', $drawn->getAttribute('system_version'));

        $this->save();
    }

    /**
     * Keeps which screens an agent still works on.
     */
    public function markInProgress(InProgressMark $mark): void
    {
        $this->setAttribute('in_progress_actor_id', $mark->actorId);
        $this->setAttribute('in_progress_screens', $mark->screens);
        $this->setAttribute('in_progress_until', $mark->until);

        $this->save();
    }

    /**
     * Drops the mark of screens that are worked on, as a new version does that names none.
     */
    public function clearInProgress(): void
    {
        $this->in_progress_actor_id->clear();

        $this->setAttribute('in_progress_screens', []);
        $this->setAttribute('in_progress_until', null);

        $this->save();
    }

    /**
     * Ends the mark while its version stays, so the screens show as they are.
     */
    public function endProgress(): void
    {
        if ($this->in_progress_actor_id->isEmpty()) {
            return;
        }

        $this->clearInProgress();

        $this->raise(new ArtifactProgressEnded($this->id, $this->number, $this->actor_id));
    }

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
     * Notes that a file of a chat went into the artifact, which stays so; refused for one that is shared.
     */
    public function noteChatFile(ArtifactFile $file): void
    {
        $this->assertTakesChatFile($file->name->get());

        if ($this->holds_chat_file) {
            return;
        }

        $this->holds_chat_file = true;

        $this->save();
    }

    /**
     * Deletes the versions beyond the newest ones.
     */
    public function keepNewestVersions(KeptVersionsData $kept): void
    {
        $beyond = $this->versions()->scopes(['unheld' => []])->orderByDesc('number')
            ->offset($kept->count)->limit(QueryLimit::RECORD_LIMIT)->pluck('id');

        if ($beyond->isNotEmpty()) {
            $this->versions()->whereKey($beyond->all())->delete();
        }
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
        $this->raise(new ArtifactScreensMade(
            $this->id,
            $this->number,
            $this->actor_id,
            $version->actor_id,
            $version->id,
            $version->number,
            $this->version,
        ));
    }

    /**
     * Raises that an agent stopped while screens are not shown.
     *
     * @param  BrokenScreensData  $data
     * @return void
     */
    public function announceLeftBroken(BrokenScreensData $data): void
    {
        $this->raise(
            new ArtifactLeftBroken($this->id, $this->number, $this->user_id, $data->agentActorId, $data->screens),
        );
    }

    /**
     * Raises that screens of a version that were made before are made or given up again.
     */
    public function announceRemade(ArtifactVersion $version): void
    {
        $this->raise(new ArtifactScreensRemade($this->id, $this->number, $this->actor_id, $version->id));
    }

    /**
     * Raises that a screen that was given up waits to be made again.
     */
    public function announceScreenTriedAgain(): void
    {
        $this->raise(new ArtifactScreenTriedAgain($this->id, $this->number, $this->actor_id));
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a design system made by anyone but a person.
     *
     * @param  Actor  $actor
     * @param  CreateArtifactData  $data
     * @return void
     */
    private static function assertMayBeMadeBy(Actor $actor, CreateArtifactData $data): void
    {
        $isPerson = Container::getInstance()->make(UserActorType::class)->includes($actor);

        if ($data->type->is(ArtifactType::System) && ! $isPerson) {
            throw ArtifactRefused::systemByPersonOnly();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertSharableBy(Actor $actor): void
    {
        $container = Container::getInstance();

        $mayUpdate = $container->make(ArtifactPolicy::class)->update($actor, $this);

        if (! $mayUpdate && ! $container->make(UserPermissions::class)->coversAll($actor)) {
            throw ShareRefused::notYours(RecordReference::of($this)->toText());
        }

        if ($this->holds_chat_file && ! $container->make(UserActorType::class)->includes($actor)) {
            throw ArtifactRefused::sharedByPersonOnly(
                $container->make(ActorNameReader::class)->nameOrGone($this->user_id),
            );
        }
    }

    /**
     * Refuses a file of a chat for an artifact that is shared, as whoever shared it never saw that file.
     */
    public function assertTakesChatFile(string $path): void
    {
        if (RecordShare::query()->ofRecord(RecordReference::of($this))->exists()) {
            $name = Container::getInstance()->make(ActorNameReader::class)->nameOrGone($this->user_id);

            throw ArtifactRefused::sharedTakesNoChatFile($path, $name);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shareNote(): Option
    {
        if ($this->holds_chat_file) {
            return new Some(__('artifacts.share.holds_chat_file'));
        }

        return new None();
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
     * The agent that works on the screen of the name; none when nobody does, or the mark has held too long.
     *
     * @param  string  $screen
     * @return Option<string>
     */
    public function workerOn(string $screen): Option
    {
        $marked = $this->in_progress_screens;
        $isMarked = in_array(InProgressMark::ALL_SCREENS, $marked, true) || in_array($screen, $marked, true);

        if (! $isMarked) {
            return new None();
        }

        return $this->worker();
    }

    /**
     * The agent that works on screens of the artifact; none when nobody does, or the mark has held too long.
     *
     * @return Option<string>
     */
    public function worker(): Option
    {
        if ($this->in_progress_until === null || $this->in_progress_until->isPast()) {
            return new None();
        }

        return Option::fromValue($this->in_progress_actor_id->getOrElse(null));
    }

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
     * The version of the number that can be played; a design system has none.
     *
     * @param  int  $number
     * @return Option<ArtifactVersion>
     */
    public function playableVersion(int $number): Option
    {
        if ($this->type->is(ArtifactType::System)) {
            return new None();
        }

        return $this->versionNumbered($number);
    }

    /**
     * The last version published while no screen was worked on; none when no kept one was.
     *
     * @return Option<int>
     */
    public function finishedVersion(): Option
    {
        return Option::fromValue($this->versions()->where('is_in_progress', false)->max('number'));
    }

    /**
     * The files of the version by their names; none for a version it does not keep.
     *
     * @param  int  $number
     * @return Collection<string, ArtifactFile>
     */
    public function filesAt(int $number): Collection
    {
        return $this->versionNumbered($number)
            ->map(static fn (ArtifactVersion $version): Collection => $version->files())
            ->getOrCall(static fn (): Collection => new Collection());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactResource
    {
        return ArtifactResource::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('artifacts.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('artifacts.actions.open');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'artifacts.show', $this->title);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ArtifactListItemData::besideRecords($this);
    }

    /**
     * The actions in the menu of its row and its pages.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ArtifactActionsData::from($this);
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
     * Limits the artifacts to those with screens that are marked as worked on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inProgress(Builder $query): void
    {
        $query->whereNotNull('in_progress_actor_id');
    }

    /**
     * Limits the artifacts to those the agent marked.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function inProgressBy(Builder $query, string $actorId): void
    {
        $query->where('in_progress_actor_id', $actorId);
    }

    /**
     * Limits the artifacts to those of the type.
     *
     * @param  Builder<self>  $query
     * @param  ArtifactType  $type
     */
    #[Scope]
    protected function forType(Builder $query, ArtifactType $type): void
    {
        $query->where('type', $type);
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
