<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Toolkits\Catalogue\ToolkitDigest;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ToolkitEntryActionsData;
use Domain\Toolkits\Data\ToolkitEntryReaderData;
use Domain\Toolkits\Dto\AgentLimit;
use Domain\Toolkits\Dto\ArchiveReview;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Dto\EntryReview;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Events\ToolkitEntryArchived;
use Domain\Toolkits\Events\ToolkitEntryCreated;
use Domain\Toolkits\Events\ToolkitEntryEvent;
use Domain\Toolkits\Events\ToolkitEntryRevisionReleased;
use Domain\Toolkits\Events\ToolkitEntryUpdated;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Http\Dialogs\CopyToolkitDialog;
use Domain\Toolkits\Http\Dialogs\EditToolkitDialog;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\Concerns\Api\ToolkitEntryRelationApi;
use Domain\Toolkits\Resources\ToolkitEntryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * A kit or a tool of the catalogue, under a key that never changes: created at version 1, each change a new revision,
 * and a local entry archived once nothing uses it. An entry that ships with the journal is never changed here.
 *
 * @property string $id
 * @property string $key
 * @property EntryType $type
 * @property EntryOrigin $origin
 * @property string $name
 * @property int $version
 * @property EntryDefinitionData $definition
 * @property string $words
 * @property ClearableOption<string> $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $actor_id
 * @property-read ToolkitRevision|null $latestRevision
 * @property-read Collection<int, ToolkitRevision> $revisions
 * @property-read int|null $revisions_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> available()
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forOrigin(\Domain\Toolkits\Enums\EntryOrigin $origin)
 * @method static \App\Engine\Domains\ModelQuery<static> forType(\Domain\Toolkits\Enums\EntryType $type)
 * @method static \App\Engine\Domains\ModelQuery<static> forTypes(list<\Domain\Toolkits\Enums\EntryType> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> loadingRevisions(list<int> $numbers)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> offeringAnyProgram(list<string> $programs)
 * @method static \App\Engine\Domains\ModelQuery<static> onAnyStep(list<string> $stepKeys)
 * @method static \App\Engine\Domains\ModelQuery<static> orderedByKey()
 * @method static \App\Engine\Domains\ModelQuery<static> orderedByName()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> reachingKey(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> shipped()
 * @method static \App\Engine\Domains\ModelQuery<static> withKeys(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutKeys(list<string> $keys)
 *
 * @mixin \Eloquent
 */
#[LeadingActionSignal]
#[Table('toolkit_entries')]
#[Searchable('name', 'key', 'words')]
#[ReloadSignal(ToolkitEntryEvent::class)]
#[FoundAs(Icon::Toolbox, 'toolkits.search.toolkit')]
#[Dialog(CopyToolkitDialog::class, EditToolkitDialog::class)]
#[Mentionable(['toolkit'], ['name' => ColumnMatch::ExactText])]
#[WrittenBy]
final class ToolkitEntry extends RootModel implements ActionableRecord, ReadableRecord, SearchableRecord
{
    use BelongsToOneActor;
    use MatchesWords;
    use ToolkitEntryRelationApi;

    public const string WORDS_COLUMN = 'words';

    protected $hidden = ['actor_id'];

    /**
     * @var array<string, int>
     */
    protected $attributes = ['version' => 1];

    /**
     * @column actor_id \App\Engine\Options\ClearableOption<string>
     * @column definition \Domain\Toolkits\Data\EntryDefinitionData
     * @column type \Domain\Toolkits\Enums\EntryType
     * @column origin \Domain\Toolkits\Enums\EntryOrigin
     * @column archived_at \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'actor_id' => ClearableOption::class,
            'type' => EntryType::class,
            'origin' => EntryOrigin::class,
            'version' => 'integer',
            'definition' => EntryDefinitionData::class,
            'archived_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new entry of the actor from the review at version 1, with its first revision.
     */
    public static function create(Actor $actor, EntryReview $review): self
    {
        $entry = new self();

        $entry->setActor($actor);

        $entry->appendFirst($review);

        return $entry;
    }

    /**
     * A new entry the journal ships, which belongs to nobody.
     */
    public static function createShipped(EntryReview $review): self
    {
        $entry = new self();

        $entry->appendFirst($review);

        return $entry;
    }

    // ----------[ Mutations ]----------

    /**
     * The entry with the review as its next revision; refused for a shipped or archived entry, or a review made from
     * an older version.
     *
     * @param  EntryReview  $review
     * @param  AgentLimit  $limit
     * @return void
     *
     * @throws ToolkitRefused
     */
    public function updateWith(EntryReview $review, AgentLimit $limit = new AgentLimit()): void
    {
        $this->assertEditable($review);
        $this->assertWithin($limit, $review);

        $this->version++;

        $this->appendRevision($review);

        $this->raise(new ToolkitEntryUpdated($this->id, $this->version));
    }

    /**
     * The shipped entry with the installed release's review as its next revision, offered again if it was cancelled.
     *
     * @param  EntryReview  $review
     *
     * @throws ToolkitRefused
     */
    public function releaseRevision(EntryReview $review): void
    {
        $this->assertReleasable($review);

        $this->archived_at->clear();

        $this->version++;

        $this->appendRevision($review);

        $this->raise(new ToolkitEntryRevisionReleased($this->id, $this->version));
    }

    /**
     * Withdraws a shipped entry the installed release no longer ships; saved choices keep the revisions they pinned.
     *
     * @throws ToolkitRefused
     */
    public function retire(): void
    {
        $this->assertShipped();
        $this->assertAvailable();

        $this->archived_at = now();
        $this->version++;

        $this->save();

        $this->raise(new ToolkitEntryArchived($this->id, $this->version));
    }

    /**
     * Archives the local entry nothing uses any more; its revisions and every session that ran it stay.
     *
     * @param  ArchiveReview  $review
     *
     * @throws ToolkitRefused
     */
    public function archive(ArchiveReview $review): void
    {
        $this->assertArchivable($review);

        $this->archived_at = now();
        $this->version++;

        $this->save();

        $this->raise(new ToolkitEntryArchived($this->id, $this->version));
    }

    // ----------[ Relations ]----------

    /**
     * The newest revisions of the entry, the last one first.
     *
     * @param  int  $limit
     * @return HasMany<ToolkitRevision, $this>
     */
    public function newestRevisions(int $limit): HasMany
    {
        return $this->revisions()->latest('number')->limit($limit);
    }

    /**
     * Every revision of the entry, its first one included.
     *
     * @return HasMany<ToolkitRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ToolkitRevision::class);
    }

    /**
     * The entry's newest revision.
     *
     * @return HasOne<ToolkitRevision, $this>
     */
    public function latestRevision(): HasOne
    {
        return $this->hasOne(ToolkitRevision::class)->ofMany('number', 'max');
    }

    /**
     * The revision of the number, when the entry had it.
     *
     * @param  int  $number
     * @return HasMany<ToolkitRevision, $this>
     */
    public function revisionsNumbered(int $number): HasMany
    {
        return $this->revisions()->withNumber($number);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the entry is offered with this name and definition as its newest revision.
     */
    public function holdsRelease(EntryDefinitionData $definition, string $name): bool
    {
        $digest = ToolkitDigest::of($definition->stored());
        $isAvailable = $this->archived_at->isEmpty();

        return $isAvailable && $this->findLatestRevision()->filter(
            static fn (ToolkitRevision $revision): bool => $revision->name === $name && $revision->digest === $digest,
        )->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The catalogue entries that are not archived.
     *
     * @return ModelQuery<static>
     */
    #[Override]
    public static function offeredQuery(): ModelQuery
    {
        return self::query()->available();
    }

    /**
     * The revision of the number as a copy starts from; refused for an archived entry or a number it never had.
     *
     * @param  int  $number
     * @return FrozenEntryData
     *
     * @throws ToolkitRefused
     */
    public function frozenRevision(int $number): FrozenEntryData
    {
        $this->assertAvailable();

        $missing = ToolkitRefused::missing([], "{$this->key}@{$number}");

        return $this->firstRevisionsNumbered($number)
            ->map(fn (ToolkitRevision $revision): FrozenEntryData => $revision->frozen($this))
            ->getOrThrow($missing);
    }

    /**
     * The loaded revisions of the entry, each as a manifest keeps it.
     *
     * @return list<FrozenEntryData>
     */
    public function frozenRevisions(): array
    {
        return $this->revisions
            ->map(fn (ToolkitRevision $revision): FrozenEntryData => $revision->frozen($this))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'toolkits.show', $this->name)
            ->withLine($this->type->label())
            ->withAddress(ToolkitListFilter::addressOf($this));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitEntryResource
    {
        return ToolkitEntryResource::from($this);
    }

    /**
     * Who wrote the version: who changed it by hand, or else, for the first one, whose entry it is. None for one the
     * journal ships, and for a later one nobody is recorded for.
     *
     * @param  int  $version
     * @return Option<string>
     */
    public function authorOf(int $version): Option
    {
        $written = $this->revisionsNumbered($version)
            ->option()
            ->flatMap(static fn (ToolkitRevision $revision): Option => $revision->actor_id->map(strval(...)));

        if ($version > 1) {
            return $written;
        }

        return $written->orElse($this->actor_id->map(strval(...)));
    }

    /**
     * The entry's newest revision as a manifest keeps it.
     */
    public function frozen(): FrozenEntryData
    {
        return $this->currentRevision()->frozen($this);
    }

    /**
     * The entry's revision of the version as a manifest keeps it.
     */
    public function frozenAt(int $version): FrozenEntryData
    {
        return $this->revisionsNumbered($version)->firstOrFail()->frozen($this);
    }

    /**
     * How a manifest names the entry's newest revision.
     */
    public function reference(): EntryReferenceData
    {
        return $this->frozen()->reference;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ToolkitEntryActionsData::from($this);
    }

    /**
     * The keys of the entries of the type this one names itself.
     *
     * @param  EntryType  $type
     * @return list<string>
     */
    public function linkedKeys(EntryType $type): array
    {
        $keys = [];

        foreach ($this->definition->typed()->links() as $link) {
            if ($link->type->is($type)) {
                $keys[] = $link->reference->key;
            }
        }

        return $keys;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return ToolkitEntryReaderData::from($this);
    }

    /**
     * The command names the entry offers itself.
     *
     * @return list<string>
     */
    public function availablePrograms(): array
    {
        return $this->definition->typed()->availablePrograms();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a new entry under a taken key, or one whose review changed since its author saw it.
     *
     * @param  EntryReview  $review
     *
     * @throws ToolkitRefused
     */
    private function assertCreatable(EntryReview $review): void
    {
        if ($review->isKeyTaken) {
            throw ToolkitRefused::keyTaken($review->key);
        }

        $this->assertSameReview($review);
    }

    /**
     * Refuses contents the limit does not allow.
     *
     * @param  AgentLimit  $limit
     * @param  EntryReview  $review
     * @return void
     *
     * @throws ToolkitRefused
     */
    private function assertWithin(AgentLimit $limit, EntryReview $review): void
    {
        $before = array_keys($this->frozen()->linkedPins());
        $after = array_map(static fn (EntryLink $link): string => $link->reference->pin(), $review->definition->links());

        if (! $limit->allows($before, $after)) {
            throw ToolkitRefused::inUseByAgents();
        }
    }

    /**
     * Refuses to change a shipped or archived entry, or one that changed since the review was read.
     *
     * @param  EntryReview  $review
     *
     * @throws ToolkitRefused
     */
    private function assertEditable(EntryReview $review): void
    {
        $this->assertLocal();

        if ($review->expectedVersion !== $this->version) {
            throw ToolkitRefused::stale();
        }

        $this->assertSameReview($review);
    }

    /**
     * Refuses a change whose review no longer matches the one its author saw.
     *
     * @param  EntryReview  $review
     *
     * @throws ToolkitRefused
     */
    private function assertSameReview(EntryReview $review): void
    {
        if ($review->fingerprint !== $review->givenFingerprint) {
            throw ToolkitRefused::previewChanged();
        }
    }

    /**
     * Refuses to archive a shipped or archived entry, one that changed since it was checked, or one still in use.
     *
     * @param  ArchiveReview  $review
     *
     * @throws ToolkitRefused
     */
    private function assertArchivable(ArchiveReview $review): void
    {
        $this->assertLocal();

        if ($review->expectedVersion !== $this->version) {
            throw ToolkitRefused::stale();
        }

        if ($review->blockerCount > 0) {
            throw ToolkitRefused::inUse($review->blockerCount, $review->firstBlockers);
        }
    }

    /**
     * Refuses an entry that ships with the journal or is archived.
     *
     * @throws ToolkitRefused
     */
    private function assertLocal(): void
    {
        if ($this->origin->is(EntryOrigin::Shipped)) {
            throw ToolkitRefused::shipped();
        }

        $this->assertAvailable();
    }

    /**
     * Refuses a release revision of an entry that does not ship with the journal, or that changed since its review.
     *
     * @param  EntryReview  $review
     *
     * @throws ToolkitRefused
     */
    private function assertReleasable(EntryReview $review): void
    {
        $this->assertShipped();

        if ($review->expectedVersion !== $this->version) {
            throw ToolkitRefused::stale();
        }
    }

    /**
     * Refuses an entry that does not ship with the journal.
     *
     * @throws ToolkitRefused
     */
    private function assertShipped(): void
    {
        if ($this->origin->isNot(EntryOrigin::Shipped)) {
            throw ToolkitRefused::notShipped();
        }
    }

    /**
     * Refuses an archived entry.
     *
     * @throws ToolkitRefused
     */
    private function assertAvailable(): void
    {
        if ($this->archived_at->isDefined()) {
            throw ToolkitRefused::archived();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Saves the entry at version 1 with the review as its first revision.
     *
     * @param  EntryReview  $review
     *
     * @throws ToolkitRefused
     */
    private function appendFirst(EntryReview $review): void
    {
        $this->assertCreatable($review);

        $this->key = $review->key;

        $this->type = $review->definition->type;

        $this->origin = $review->origin;

        $this->appendRevision($review);

        $this->raise(new ToolkitEntryCreated($this->id, $this->version));
    }

    /**
     * Writes the review's name and definition on the entry and keeps them as its revision of the current version.
     */
    private function appendRevision(EntryReview $review): void
    {
        $this->name = $review->name;

        $this->words = implode(' ', [$this->key, $review->name, ...$review->commands]);

        $this->definition = $review->definition;

        $this->save();

        $this->createRevision($review);
    }

    /**
     * The newest revision as it was loaded for a list, or else as it is stored now.
     */
    private function currentRevision(): ToolkitRevision
    {
        if ($this->relationLoaded('latestRevision')) {
            return Option::fromValue($this->latestRevision)->getOrCall($this->getLatestRevision(...));
        }

        return $this->getLatestRevision();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the entries to those not archived.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * Limits the entries to those of the keys.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function withKeys(Builder $query, array $keys): void
    {
        $query->whereIn('key', $keys);
    }

    /**
     * Limits the entries to those whose current revision reaches the key, other than the entry of the key itself.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function reachingKey(Builder $query, string $key): void
    {
        $query->where('key', '!=', $key)->whereHas(
            'revisions',
            static fn (Builder $revisions): Builder => $revisions
                ->whereColumn('toolkit_revisions.number', 'toolkit_entries.version')
                ->whereJsonContains('reachable_keys', $key),
        );
    }

    /**
     * Limits the entries to the tools whose current definition offers any of the programs.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $programs
     */
    #[Scope]
    protected function offeringAnyProgram(Builder $query, array $programs): void
    {
        $query->where('type', EntryType::Tool)->where(static function (Builder $tools) use ($programs): void {
            foreach ($programs as $program) {
                $tools->orWhereJsonContainsKey("definition->value->programs->{$program}");
            }
        });
    }

    /**
     * Limits the entries to those that ship with the journal.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function shipped(Builder $query): void
    {
        $query->where('origin', EntryOrigin::Shipped);
    }

    /**
     * Limits the entries to those of any of the types.
     *
     * @param  Builder<self>  $query
     * @param  list<EntryType>  $types
     */
    #[Scope]
    protected function forTypes(Builder $query, array $types): void
    {
        $query->whereIn('type', $types);
    }

    /**
     * Limits the entries to those of the type.
     *
     * @param  Builder<self>  $query
     * @param  EntryType  $type
     */
    #[Scope]
    protected function forType(Builder $query, EntryType $type): void
    {
        $query->where('type', $type);
    }

    /**
     * Limits the entries to those of none of the keys.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function withoutKeys(Builder $query, array $keys): void
    {
        $query->whereNotIn('key', $keys);
    }

    /**
     * Limits the entries to those of the origin.
     *
     * @param  Builder<self>  $query
     * @param  EntryOrigin  $origin
     */
    #[Scope]
    protected function forOrigin(Builder $query, EntryOrigin $origin): void
    {
        $query->where('origin', $origin);
    }

    /**
     * Limits the entries to the tools that stand on any of the install steps now.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $stepKeys
     */
    #[Scope]
    protected function onAnyStep(Builder $query, array $stepKeys): void
    {
        $query->where('type', EntryType::Tool)->whereIn('definition->value->step->key', $stepKeys);
    }

    /**
     * Orders the entries by name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderedByName(Builder $query): void
    {
        $query->orderByRaw('lower(name)')->orderBy('key');
    }

    /**
     * Orders the entries by key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderedByKey(Builder $query): void
    {
        $query->orderBy('key');
    }

    /**
     * Loads with each entry its revisions of these numbers.
     *
     * @param  Builder<self>  $query
     * @param  list<int>  $numbers
     */
    #[Scope]
    protected function loadingRevisions(Builder $query, array $numbers): void
    {
        $query->with([
            'revisions' => static fn (HasMany $revisions): HasMany => $revisions->whereIn('number', $numbers),
        ]);
    }
}
