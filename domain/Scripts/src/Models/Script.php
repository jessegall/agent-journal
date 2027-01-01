<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\ScriptActionsData;
use Domain\Scripts\Data\ScriptListItemData;
use Domain\Scripts\Data\ScriptReaderData;
use Domain\Scripts\Data\ScriptTestResultData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Dto\ScriptAccess;
use Domain\Scripts\Dto\ScriptBindingPresence;
use Domain\Scripts\Dto\ScriptVocabulary;
use Domain\Scripts\Dto\TestedSource;
use Domain\Scripts\Events\ScriptApproved;
use Domain\Scripts\Events\ScriptCompiled;
use Domain\Scripts\Events\ScriptCreated;
use Domain\Scripts\Events\ScriptDeleted;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Events\ScriptStoreValuesDeleted;
use Domain\Scripts\Events\ScriptUpdated;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Language\ScriptFormatter;
use Domain\Scripts\Models\Concerns\Api\ScriptRelationApi;
use Domain\Scripts\Nodes\StoreNode;
use Domain\Scripts\Resources\ScriptResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * A saved script: its name and its source, which reads as the script language. The root of the Scripts domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $name
 * @property string $source
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property list<string> $missing
 * @property ClearableOption<string> $binding_type
 * @property ClearableOption<string> $binding_id
 * @property-read ScriptRevision|null $approvedRevision
 * @property-read ScriptRevision|null $newestRevision
 * @property-read Collection<int, ScriptRevision> $newestRevisions
 * @property-read int|null $newest_revisions_count
 * @property-read Collection<int, ScriptTestRun> $newestTestRuns
 * @property-read int|null $newest_test_runs_count
 * @property-read Collection<int, ScriptRevision> $revisions
 * @property-read int|null $revisions_count
 * @property-read Collection<int, ScriptStoreValue> $storeValues
 * @property-read int|null $store_values_count
 * @property-read Collection<int, ScriptTestRun> $testRuns
 * @property-read int|null $test_runs_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> boundTo(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> global()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namingStores(list<string> $names)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('scripts')]
#[Searchable('name', 'source')]
#[ReloadSignal(ScriptEvent::class)]
#[FoundAs(Icon::Command, 'scripts.search.script')]
#[Mentionable(['script'], ['name' => ColumnMatch::CloseText])]
#[WrittenBy]
final class Script extends RootModel implements ActionableRecord, ListedRecord, ReadableRecord, SearchableRecord
{
    use BelongsToOneActor;
    use MatchesWords;
    use ScriptRelationApi;

    protected const string WORDS_COLUMN = 'name';

    /**
     * How many stored values a Store panel shows at most.
     */
    public const int SHOWN_STORE_VALUES = 100;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'missing' => '[]',
        'binding_type' => Option::NONE,
        'binding_id' => Option::NONE,
    ];

    /**
     * {@inheritDoc}
     *
     * @column missing list<string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'missing' => 'array',
            'binding_type' => ClearableOption::class,
            'binding_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the script and its first revision, with the actor as its owner; refused for a record of a kind no enabled
     * domain registers, or when it gives a shared store another type than one of the saved scripts does.
     *
     * @param  Actor  $actor
     * @param  Option<RecordReference>  $binding  the record the script belongs to; none for a script of everybody
     * @param  ScriptBindingPresence  $presence
     * @param  CreateScriptData  $data
     * @return self
     */
    public static function create(
        Actor $actor,
        ScriptBindingPresence $presence,
        Option $binding,
        CreateScriptData $data,
    ): self {
        self::assertBindingRegistered($presence);

        $compiled = CompiledScriptData::ofSource($data->source);
        $script = new self();

        $script->assertSharedStoresMatch($compiled);

        $script->fillFromData($data);

        $script->setActor($actor);

        foreach ($binding as $record) {
            $script->binding_type = $record->type;
            $script->binding_id = $record->id;
        }

        $script->save();
        $script->createRevision($actor, $compiled);
        $script->raise(new ScriptCreated($script->id));

        return $script;
    }

    // ----------[ Mutations ]----------

    /**
     * Clears the values the actor may see: what the script keeps for others stays.
     */
    public function clearStoreBy(Actor $actor): void
    {
        $values = $this->storeValues()->visibleTo($actor);

        $actorIds = $values->clone()->distinct()->textsOf('actor_id');

        if ($values->delete() > 0) {
            $this->raise(new ScriptStoreValuesDeleted($this->id, $actorIds));
        }
    }

    /**
     * Changes the script to the given values; a new source becomes its next revision and the text being edited.
     * Refused when the new source gives a shared store another type than one of the saved scripts does.
     */
    public function updateWith(Actor $actor, ScriptAccess $access, UpdateScriptData $data): void
    {
        $this->assertNotChangedSince($access);

        $this->fillFromData($data, $this->formatted(...));

        $isSourceChanged = $this->isDirty('source');

        $this->save();

        if ($isSourceChanged) {
            $compiled = CompiledScriptData::ofSource($this->source);

            $this->assertSharedStoresMatch($compiled);

            $this->createRevision($actor, $compiled);
        }

        $this->raise(new ScriptUpdated($this->id));
    }

    /**
     * Lets the version run for others than its writer; refused for anyone but a user, and once a newer one was saved.
     */
    public function approve(ScriptRevision $revision, Actor $user, ScriptVocabulary $vocabulary): void
    {
        $this->assertApprovableBy($user);

        $this->assertNewest($revision);

        $revision->approve($user);

        // Another version runs from here on, with words of its own.
        $this->load(['newestRevision', 'approvedRevision']);

        $this->missing = $this->missingFrom($vocabulary)->getOrElse($this->missing);

        $this->save();

        $this->raise(new ScriptApproved($this->id));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new ScriptDeleted($this->id));

        return $deleted;
    }

    /**
     * Compiles the newest version again when its text reads now, and the one that runs while the newest waits for a user;
     * keeps the words the running one uses that the journal does not hold. Gives whether the script stopped running
     * because of them.
     */
    public function compileAgain(ScriptVocabulary $vocabulary): bool
    {
        $wasRunning = $this->missing === [];

        $this->load(['newestRevision', 'approvedRevision']);

        foreach ($this->countingRevisions() as $revision) {
            $revision->compileAgain();
        }

        $this->missing = $this->missingFrom($vocabulary)->getOrElse($this->missing);

        $this->save();

        $this->raise(new ScriptCompiled($this->id));

        return $wasRunning && $this->missing !== [];
    }

    /**
     * Adds the results of a test of the source, run by the actor.
     *
     * @param  Actor  $actor
     * @param  list<ScriptTestResultData>  $results
     * @param  TestedSource  $source
     * @return ScriptTestRun
     */
    public function addTestRun(Actor $actor, array $results, TestedSource $source): ScriptTestRun
    {
        return $this->createTestRun($actor, $results, $source);
    }

    // ----------[ Relations ]----------

    /**
     * The revisions of the script's source; the newest is the one that runs.
     *
     * @return HasMany<ScriptRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ScriptRevision::class);
    }

    /**
     * The values the script keeps between its runs.
     *
     * @return HasMany<ScriptStoreValue, $this>
     */
    public function storeValues(): HasMany
    {
        return $this->hasMany(ScriptStoreValue::class, 'script_id');
    }

    /**
     * The revisions of the script, the newest first.
     *
     * @return HasMany<ScriptRevision, $this>
     */
    public function newestRevisions(): HasMany
    {
        return $this->revisions()->newestNumberFirst();
    }

    /**
     * The newest revision of the script, read with many scripts at once.
     *
     * @return HasOne<ScriptRevision, $this>
     */
    public function newestRevision(): HasOne
    {
        return $this->hasOne(ScriptRevision::class)->latestOfMany('number');
    }

    /**
     * The newest revision that needs no user any more, read with many scripts at once.
     *
     * @return HasOne<ScriptRevision, $this>
     */
    public function approvedRevision(): HasOne
    {
        return $this->hasOne(ScriptRevision::class)->ofMany(
            ['number' => 'max'],
            static fn (Builder $revisions): Builder => $revisions->whereNotNull('approved_by_actor_id'),
        );
    }

    /**
     * The test runs of the script.
     *
     * @return HasMany<ScriptTestRun, $this>
     */
    public function testRuns(): HasMany
    {
        return $this->hasMany(ScriptTestRun::class);
    }

    /**
     * The test runs of the script, the newest first.
     *
     * @return HasMany<ScriptTestRun, $this>
     */
    public function newestTestRuns(): HasMany
    {
        return $this->testRuns()->newestFirst();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the newest version waits for a user: an agent wrote it, and it would run for others than that agent.
     */
    public function needsApproval(): bool
    {
        return $this->firstNewestRevision()
            ->filter(fn (ScriptRevision $newest): bool => $newest->needsApprovalFor($this->actor_id))
            ->isDefined();
    }

    /**
     * The revision approved before the newest, while the newest waits for a user; none for one that waits for nobody, or
     * that had no approved one yet.
     *
     * @return Option<ScriptRevision>
     */
    public function revisionUntilApproval(): Option
    {
        $newest = Option::fromValue($this->newestRevision);
        $waiting = $newest->filter(fn (ScriptRevision $found): bool => $found->needsApprovalFor($this->actor_id));

        return $waiting->flatMap(fn (): Option => Option::fromValue($this->approvedRevision));
    }

    /**
     * The revision that runs: nobody takes a script away from others by changing it, so while the newest waits for a user
     * the one approved before it goes on.
     *
     * @return Option<ScriptRevision>
     */
    public function runningRevision(): Option
    {
        return $this->revisionUntilApproval()->orElse(Option::fromValue($this->newestRevision));
    }

    // ----------[ Getters ]----------

    /**
     * The values the script keeps that the viewer may see, those that changed last, and no more than a panel shows.
     *
     * @param  Actor  $viewer
     * @return Collection<int, ScriptStoreValue>
     */
    public function newestStoreValuesFor(Actor $viewer): Collection
    {
        return $this->storeValues()->visibleTo($viewer)->lastChanged(self::SHOWN_STORE_VALUES)->get();
    }

    /**
     * The number of values the viewer may see for the script.
     */
    public function storeValueCountFor(Actor $viewer): int
    {
        return $this->storeValues()->visibleTo($viewer)->count();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'scripts.show', $this->name);
    }

    /**
     * The record the script belongs to; none for a script of everybody.
     *
     * @return Option<RecordReference>
     */
    public function binding(): Option
    {
        foreach ($this->binding_type as $type) {
            foreach ($this->binding_id as $id) {
                return new Some(new RecordReference($type, $id));
            }
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ScriptResource
    {
        return ScriptResource::from($this);
    }

    /**
     * The script with its owner and its source.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return ScriptReaderData::from($this);
    }

    /**
     * The script as an item of the scripts list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ScriptListItemData::from($this);
    }

    /**
     * The newest revision, and the one that runs when that is another.
     *
     * @return list<ScriptRevision>
     */
    public function countingRevisions(): array
    {
        $revisions = [...Option::fromValue($this->newestRevision), ...$this->runningRevision()];

        return collect($revisions)->unique('id')->values()->all();
    }

    /**
     * The words the running version uses that the journal does not hold; none when it was never compiled.
     *
     * @param  ScriptVocabulary  $vocabulary
     * @return Option<list<string>>
     */
    public function missingFrom(ScriptVocabulary $vocabulary): Option
    {
        return $this->runningRevision()
            ->flatMap(static fn (ScriptRevision $running): Option => $running->compiled)
            ->map(static fn (CompiledScriptData $compiled): array => $vocabulary->missingOf($compiled->uses));
    }

    /**
     * The shared stores the script declares, in its newest version or in the one that runs, each once.
     *
     * @return list<StoreNode>
     */
    public function sharedStores(): array
    {
        $stores = [];

        foreach ($this->countingRevisions() as $revision) {
            foreach ($revision->compiled as $compiled) {
                array_push($stores, ...$compiled->stores);
            }
        }

        return collect($stores)
            ->filter(static fn (StoreNode $store): bool => $store->isShared())
            ->unique('name')
            ->values()
            ->all();
    }

    /**
     * The script's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ScriptActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a version that a newer one followed.
     */
    private function assertNewest(ScriptRevision $revision): void
    {
        if ($this->firstNewestRevision()->filter($revision->is(...))->isEmpty()) {
            throw ScriptRefused::changedBeforeApproval();
        }
    }

    /**
     * Refuses anyone but a user the approval of the script.
     */
    private function assertApprovableBy(Actor $actor): void
    {
        if (! new UserActorType()->includes($actor)) {
            throw ScriptRefused::onlyUsersApprove();
        }
    }

    /**
     * Refuses a source that gives a shared store another type than one of the other saved scripts does; those are read
     * only when the source declares a shared store.
     */
    private function assertSharedStoresMatch(CompiledScriptData $compiled): void
    {
        if (! $compiled->declaresSharedStore()) {
            return;
        }

        $competingScripts = $this->siblingScripts()->load(['newestRevision', 'approvedRevision']);

        foreach ($competingScripts as $saved) {
            foreach ($saved->countingRevisions() as $revision) {
                $clashes = $revision->compiled->map($compiled->sharedStoreClashesWith(...))->getOrElse([]);

                foreach ($clashes as $store) {
                    throw ScriptRefused::sharedStoreType($store, $saved->name);
                }
            }
        }
    }

    /**
     * Refuses a script of a record whose kind no enabled domain registers.
     */
    private static function assertBindingRegistered(ScriptBindingPresence $presence): void
    {
        if (! $presence->isRegistered) {
            throw ScriptRefused::unknownBinding();
        }
    }

    /**
     * Refuses a save over a version saved after the writer started.
     */
    private function assertNotChangedSince(ScriptAccess $access): void
    {
        if ($access->isOlderThan($this->source)) {
            throw ScriptRefused::changedSince();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Every script but this one; every script while this one is not saved yet.
     *
     * @return Collection<int, self>
     */
    private function siblingScripts(): Collection
    {
        $others = self::query();

        if ($this->exists) {
            $others->whereKeyNot($this->id);
        }

        return new Collection($others->inPartsById()->all());
    }

    /**
     * A value of the change as the script keeps it: its text in the order of a script.
     */
    private function formatted(mixed $value, string $property): mixed
    {
        if ($property === 'source') {
            return ScriptFormatter::format($value);
        }

        return $value;
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the scripts of which some version declares a store by one of these names.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $names
     */
    #[Scope]
    protected function namingStores(Builder $query, array $names): void
    {
        $query->whereHas('revisions', self::declaringStore(?, $names));
    }

    /**
     * Keeps the scripts of everybody, those that belong to no record.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function global(Builder $query): void
    {
        $query->whereNull('binding_type');
    }

    /**
     * Keeps the scripts that belong to the record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function boundTo(Builder $query, RecordReference $record): void
    {
        $query->where('binding_type', $record->type)->where('binding_id', $record->id);
    }

    /**
     * Orders the scripts newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Narrows the versions to those that declare a store by one of the names.
     *
     * @param  Builder<ScriptRevision>  $revisions
     * @param  list<string>  $names
     */
    private static function declaringStore(Builder $revisions, array $names): void
    {
        $revisions->where(self::storeAmong(?, $names));
    }

    /**
     * Narrows the versions to those with one of the stores.
     *
     * @param  Builder<ScriptRevision>  $either
     * @param  list<string>  $names
     */
    private static function storeAmong(Builder $either, array $names): void
    {
        foreach ($names as $name) {
            $either->orWhereJsonContains('compiled->stores', [['name' => $name]]);
        }
    }
}
