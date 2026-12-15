<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\ScriptActionsData;
use Domain\Scripts\Data\ScriptListItemData;
use Domain\Scripts\Data\ScriptReaderData;
use Domain\Scripts\Data\ScriptTestResultData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Dtos\ScriptAccess;
use Domain\Scripts\Dtos\ScriptVocabulary;
use Domain\Scripts\Dtos\TestedSource;
use Domain\Scripts\Events\ScriptCompiled;
use Domain\Scripts\Events\ScriptCreated;
use Domain\Scripts\Events\ScriptDeleted;
use Domain\Scripts\Events\ScriptEvent;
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
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
 * @property string $binding_type
 * @property string $binding_id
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
 * @method static \App\Engine\Domains\ModelQuery<static> global()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('scripts')]
final class Script extends RootModel implements ActionableRecord, ListedRecord, ReadableRecord
{
    use MatchesWords;
    use ScriptRelationApi;

    protected const string WORDS_COLUMN = 'name';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'missing' => '[]',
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
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the script and its first revision, with the actor as its owner; refused when it gives a shared store
     * another type than one of the saved scripts does.
     *
     * @param  Actor  $actor
     * @param  Option<RecordReference>  $binding  the record the script belongs to; none for a script of everybody
     * @param  list<self>  $savedScripts
     * @param  CreateScriptData  $data
     * @return self
     */
    public static function create(Actor $actor, Option $binding, array $savedScripts, CreateScriptData $data): self
    {
        $compiled = CompiledScriptData::ofSource($data->source);

        self::assertSharedStoresMatch($compiled, $savedScripts, '');

        $script = new self();

        $script->fillFromData($data);

        $script->actor_id = $actor->getKey();
        $script->binding_type = $binding->map(static fn (RecordReference $record): string => $record->type)->getOrElse('');
        $script->binding_id = $binding->map(static fn (RecordReference $record): string => $record->id)->getOrElse('');

        $script->save();
        $script->createRevision($actor, $compiled);
        $script->raise(new ScriptCreated($script->id));

        return $script;
    }

    // ----------[ Mutations ]----------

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

    /**
     * Changes the script to the given values; a new source becomes its next revision and the text being edited.
     * Refused when the new source gives a shared store another type than one of the saved scripts does.
     *
     * @param  Actor  $actor
     * @param  list<self>  $savedScripts
     * @param  ScriptAccess  $access
     * @param  UpdateScriptData  $data
     */
    public function updateWith(Actor $actor, array $savedScripts, ScriptAccess $access, UpdateScriptData $data): void
    {
        $this->assertEditable($access);
        $this->assertNotChangedSince($access);

        $this->fillFromData($data, $this->formatted(...));

        $isSourceChanged = $this->isDirty('source');

        $this->save();

        if ($isSourceChanged) {
            $compiled = CompiledScriptData::ofSource($this->source);

            self::assertSharedStoresMatch($compiled, $savedScripts, $this->id);

            $this->createRevision($actor, $compiled);
        }

        $this->raise(new ScriptUpdated($this->id));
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
     * A value of the change as the script keeps it: its text in the order of a script.
     */
    private function formatted(mixed $value, string $property): mixed
    {
        if ($property === 'source') {
            return ScriptFormatter::format($value);
        }

        return $value;
    }

    /**
     * Compiles the newest version again when its text reads now, and keeps the words it uses that the journal does not
     * hold; gives whether the script stopped running because of them.
     */
    public function compileAgain(ScriptVocabulary $vocabulary): bool
    {
        $wasRunning = $this->missing === [];
        $revision = $this->firstNewestRevision()->get();

        $revision->compileAgain();

        $missing = $revision->compiled->map(
            static fn (CompiledScriptData $compiled): array => $vocabulary->missingOf($compiled->uses),
        );

        $this->missing = $missing->getOrElse($this->missing);

        $this->save();

        $this->raise(new ScriptCompiled($this->id));

        return $wasRunning && $this->missing !== [];
    }

    /**
     * Deletes the script when its writer may change it.
     */
    public function deleteBy(ScriptAccess $access): void
    {
        $this->assertEditable($access);

        $this->delete();
    }

    // ----------[ Getters ]----------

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
     * The record the script belongs to; none for a script of everybody.
     *
     * @return Option<RecordReference>
     */
    public function binding(): Option
    {
        if ($this->binding_type === '') {
            return None::create();
        }

        return new Some(new RecordReference($this->binding_type, $this->binding_id));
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

    /**
     * The shared stores the newest version of the script declares.
     *
     * @return list<StoreNode>
     */
    public function sharedStores(): array
    {
        $newest = $this->firstNewestRevision();
        $compiled = $newest->flatMap(static fn (ScriptRevision $revision): Option => $revision->compiled);
        $stores = $compiled->map(static fn (CompiledScriptData $found): array => $found->stores)->getOrElse([]);

        $shared = array_filter($stores, static fn (StoreNode $store): bool => $store->isShared());

        return array_values($shared);
    }

    /**
     * Whether the newest version of the script declares the shared store kept under the name.
     */
    public function hasSharedStore(string $storeName): bool
    {
        return array_any($this->sharedStores(), static fn (StoreNode $store): bool => $store->name === $storeName);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a source that gives a shared store another type than one of the other saved scripts does.
     *
     * @param  CompiledScriptData  $compiled
     * @param  list<self>  $savedScripts  with their newest revision loaded
     * @param  string  $scriptId  the id of the script being saved, which is left out; empty for a new one
     */
    private static function assertSharedStoresMatch(
        CompiledScriptData $compiled,
        array $savedScripts,
        string $scriptId,
    ): void {
        $restOfScripts = array_filter($savedScripts, static fn (self $saved): bool => $saved->id !== $scriptId);

        foreach ($restOfScripts as $saved) {
            $newest = Option::fromValue($saved->newestRevision);
            $savedCompiled = $newest->flatMap(static fn (ScriptRevision $revision): Option => $revision->compiled);
            $clashes = $savedCompiled->map($compiled->sharedStoreClashesWith(...))->getOrElse([]);

            foreach ($clashes as $store) {
                throw ScriptRefused::sharedStoreType($store, $saved->name);
            }
        }
    }

    /**
     * Refuses a change by an actor who may not change the script.
     */
    public function assertEditable(ScriptAccess $access): void
    {
        if (! $access->isEditAllowed) {
            throw ScriptRefused::notEditable();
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

    // ----------[ Queries ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            ScriptEvent::class,
        ];
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the scripts of everybody, those that belong to no record.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function global(Builder $query): void
    {
        $query->where('binding_type', '');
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
     * The script's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ScriptActionsData::from($this);
    }
}
