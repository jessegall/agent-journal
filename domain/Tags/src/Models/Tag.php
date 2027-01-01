<?php

declare(strict_types=1);

namespace Domain\Tags\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\FoundFirst;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Tags\Data\CreateTagData;
use Domain\Tags\Data\TagActionsData;
use Domain\Tags\Data\TagReaderData;
use Domain\Tags\Dto\TaggableType;
use Domain\Tags\Events\RecordsTagged;
use Domain\Tags\Events\RecordsUntagged;
use Domain\Tags\Events\TagDeleted;
use Domain\Tags\Events\TagEvent;
use Domain\Tags\Events\TagJoined;
use Domain\Tags\Events\TagRenamed;
use Domain\Tags\Exceptions\TagRefused;
use Domain\Tags\Http\Dialogs\JoinTagDialog;
use Domain\Tags\Http\Dialogs\RenameTagDialog;
use Domain\Tags\Models\Concerns\Api\TagRelationApi;
use Domain\Tags\Resources\TagResource;
use Domain\Tags\Support\TagKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * A subject that gathers records of every sort. Two names with the same key are one tag.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $name
 * @property string $key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, TaggedRecord> $taggedRecords
 * @property-read int|null $tagged_records_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> alike(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> closeTo(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecordsOfType(string $type, list<string> $recordIds)
 * @method static \App\Engine\Domains\ModelQuery<static> hiddenFrom(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> mostUsedFirst(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> openTo(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> shownTo(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> usedIn(\Domain\Tags\Dto\TaggableType $taggable, \Illuminate\Database\Eloquent\Builder<covariant \Illuminate\Database\Eloquent\Model> $recordIds, string $chosenId)
 * @method static \App\Engine\Domains\ModelQuery<static> usedLastFirst(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> usedOnce()
 *
 * @mixin \Eloquent
 */
#[FoundFirst]
#[Table('tags')]
#[Searchable('name')]
#[LeadingActionSignal]
#[ReloadSignal(TagEvent::class)]
#[FoundAs(Icon::Tag, 'tags.search.tag')]
#[Dialog(RenameTagDialog::class, JoinTagDialog::class)]
#[WrittenBy]
final class Tag extends RootModel implements ActionableRecord, PrivateRecord, ReadableRecord, SearchableRecord
{
    use BelongsToOneActor;
    use MatchesWords;
    use TagRelationApi;

    /**
     * The most characters a name holds.
     */
    public const int NAME_LIMIT = 40;

    /**
     * The most records a tag is put on or taken off at once.
     */
    public const int TAGGED_RECORD_LIMIT = 100;

    /**
     * The most tags a record has.
     */
    public const int RECORD_TAG_LIMIT = 10;

    protected const string WORDS_COLUMN = 'name';

    // ----------[ Constructors ]----------

    /**
     * A new tag with the name as the actor wrote it.
     */
    public static function create(Actor $actor, CreateTagData $data): self
    {
        $tag = new self();

        $tag->setActor($actor);

        $tag->fillFromData($data);

        $tag->key = TagKey::of($data->name);

        $tag->save();

        return $tag;
    }

    /**
     * Makes each of the names a tag, unless a tag has the name; refused for a name close to a tag the actor finds.
     *
     * @param  Actor  $actor
     * @param  list<string>  $names
     * @param  bool  $isCloseAllowed
     */
    public static function createNew(Actor $actor, array $names, bool $isCloseAllowed): void
    {
        if (! $isCloseAllowed) {
            self::assertNoneClose($names, $actor);
        }

        foreach ($names as $name) {
            if (self::query()->named($name)->doesntExist()) {
                self::create($actor, CreateTagData::new($name));
            }
        }
    }

    // ----------[ Mutations ]----------

    /**
     * Puts the tag on the records, which do not have it yet.
     *
     * @param  list<RecordReference>  $records
     * @param  Actor  $actor
     */
    public function putOn(array $records, Actor $actor): void
    {
        TaggedRecord::createFor($this, $actor, $records);

        $this->raise(new RecordsTagged($this->id));
    }

    /**
     * Removes the tag from the records.
     *
     * @param  list<RecordReference>  $records
     */
    public function removeFrom(array $records): void
    {
        $this->taggedRecords()->forRecords($records)->delete();

        $this->raise(new RecordsUntagged($this->id));
    }

    /**
     * Gives the tag another name, or another spelling of its own.
     */
    public function rename(CreateTagData $data): void
    {
        $this->assertNameFree($data);

        $this->fillFromData($data);

        $this->key = TagKey::of($data->name);

        $this->save();

        $this->raise(new TagRenamed($this->id));
    }

    /**
     * Takes over the records of the other tag, which is deleted. A record that had both has this one once.
     */
    public function joinWith(self $gone): void
    {
        TaggedRecord::queryUnder(self::query()->whereKey($gone->id))
            ->withoutTag($this->id)
            ->update(['tag_id' => $this->id]);

        $gone->delete();

        $this->raise(new TagJoined($this->id));
    }

    /**
     * Deletes the tag, which takes it off its records.
     */
    #[Override]
    public function delete(): bool
    {
        parent::delete();

        $this->raise(new TagDeleted($this->id));

        return true;
    }

    // ----------[ Relations ]----------

    /**
     * The records that have the tag, also those that are gone.
     *
     * @return HasMany<TaggedRecord, $this>
     */
    public function taggedRecords(): HasMany
    {
        return $this->hasMany(TaggedRecord::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return TagReaderData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return TagActionsData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'tags.show', $this->name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TagResource
    {
        return TagResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a name another tag has.
     */
    private function assertNameFree(CreateTagData $data): void
    {
        foreach (self::query()->named($data->name)->whereKeyNot($this->id)->get() as $namesake) {
            throw TagRefused::taken($namesake->name);
        }
    }

    /**
     * Refuses a name that is another form of the name of a tag the actor finds.
     *
     * @param  list<string>  $names
     * @param  Actor  $actor
     */
    private static function assertNoneClose(array $names, Actor $actor): void
    {
        foreach ($names as $name) {
            foreach (self::query()->mostUsedFirst($actor)->closeTo($name)->limit(1)->get() as $tag) {
                throw TagRefused::closeTo($tag->name, (int) $tag->tagged_records_count);
            }
        }
    }

    // ----------[ Scopes ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void
    {
        $query->scopes(['shownTo' => [$viewer]]);
    }

    /**
     * Keeps the tag that goes by the name, however it is spelled.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     */
    #[Scope]
    protected function named(Builder $query, string $name): void
    {
        $query->where('key', TagKey::of($name));
    }

    /**
     * Keeps the tags whose name is another form of this one, such as updates of update.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     */
    #[Scope]
    protected function closeTo(Builder $query, string $name): void
    {
        $query->whereIn('key', TagKey::closeTo($name));
    }

    /**
     * Keeps the tags whose name holds this one, or is another form of it.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     */
    #[Scope]
    protected function alike(Builder $query, string $name): void
    {
        $query->where(static fn (Builder $any): Builder => $any
            ->scopes(['containingWords' => [$name]])
            ->orWhereIn('key', TagKey::closeTo($name)));
    }

    /**
     * Keeps the tags of one record, the one it got first in front.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function forRecord(Builder $query, RecordReference $record): void
    {
        $tagged = TaggedRecord::queryUnder(self::query())->forRecords([$record]);

        $query->joinSub($tagged, 'tagged', 'tagged.tag_id', '=', 'tags.id')
            ->select('tags.*')
            ->orderBy('tagged.id');
    }

    /**
     * The tags of those records of one type, one row for each record that has one, the one it got first in front.
     *
     * @param  Builder<self>  $query
     * @param  string  $type
     * @param  list<string>  $recordIds
     */
    #[Scope]
    protected function forRecordsOfType(Builder $query, string $type, array $recordIds): void
    {
        $tagged = TaggedRecord::queryUnder(self::query())->forType($type)->whereIn('record_id', $recordIds);

        $query->joinSub($tagged, 'tagged', 'tagged.tag_id', '=', 'tags.id')
            ->select(['tags.*', 'tagged.record_id'])
            ->orderBy('tagged.id');
    }

    /**
     * Keeps the tags with a record the viewer sees.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function shownTo(Builder $query, Actor $viewer): void
    {
        $tagged = TaggedRecord::queryUnder(self::query())->shownTo($viewer);

        $query->whereIn('tags.id', $tagged->select('tag_id'));
    }

    /**
     * Keeps the tags without a record the viewer sees.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function hiddenFrom(Builder $query, Actor $viewer): void
    {
        $tagged = TaggedRecord::queryUnder(self::query())->shownTo($viewer);

        $query->whereNotIn('tags.id', $tagged->select('tag_id'));
    }

    /**
     * Keeps the tags the viewer may open: those with a record the viewer sees, and those nothing has any more.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function openTo(Builder $query, Actor $viewer): void
    {
        $existing = TaggedRecord::queryUnder(self::query())->forExistingRecords()->select('tag_id');

        $query->where(static fn (Builder $open): Builder => $open
            ->scopes(['shownTo' => [$viewer]])
            ->orWhereNotIn('tags.id', $existing));
    }

    /**
     * Keeps the tags with a record the viewer sees, with how many of them each has, the one with the most first.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function mostUsedFirst(Builder $query, Actor $viewer): void
    {
        $uses = TaggedRecord::queryUnder(self::query())->shownTo($viewer)->countedByTag();

        $query->joinSub($uses, 'uses', 'uses.tag_id', '=', 'tags.id')
            ->select(['tags.*', 'uses.tagged_records_count'])
            ->orderByDesc('uses.tagged_records_count')
            ->orderBy('tags.name');
    }

    /**
     * Keeps the tags with one record among those the viewer sees, in a query that counts them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function usedOnce(Builder $query): void
    {
        $query->where('uses.tagged_records_count', 1);
    }

    /**
     * Keeps the tags with a record the viewer sees, the one that was put on a record last in front.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function usedLastFirst(Builder $query, Actor $viewer): void
    {
        $uses = TaggedRecord::queryUnder(self::query())->shownTo($viewer)->countedByTag();

        $query->joinSub($uses, 'uses', 'uses.tag_id', '=', 'tags.id')
            ->select(['tags.*', 'uses.last_tagged_id'])
            ->orderByDesc('uses.last_tagged_id');
    }

    /**
     * Keeps the tags of the records in a list with how many of them have each, the most used first, and the chosen one
     * also when none of them has it.
     *
     * @param  Builder<self>  $query
     * @param  TaggableType  $taggable
     * @param  Builder<covariant Model>  $recordIds
     * @param  string  $chosenId
     */
    #[Scope]
    protected function usedIn(Builder $query, TaggableType $taggable, Builder $recordIds, string $chosenId): void
    {
        $ofType = TaggedRecord::queryUnder(self::query())->forType($taggable->type);

        // The records and the tags are fetched by the ids the tagged rows give, so no other one is looked at.
        FoundByAny::keep($recordIds, [$ofType->clone()->select('record_id')->toBase()]);

        FoundByAny::keep($query, [
            $ofType->clone()->select('tag_id')->toBase(),
            self::query()->whereKey($chosenId)->select('id')->toBase(),
        ]);

        $uses = TaggedRecord::queryUnder(self::query())
            ->forType($taggable->type)
            ->whereIn('record_id', $recordIds)
            ->countedByTag();

        $query->leftJoinSub($uses, 'uses', 'uses.tag_id', '=', 'tags.id')
            ->select('tags.*')
            ->selectRaw('coalesce(uses.tagged_records_count, 0) as tagged_records_count')
            ->where(static fn (Builder $any): Builder => $any
                ->whereNotNull('uses.tag_id')
                ->orWhere('tags.id', $chosenId))
            ->orderByDesc('tagged_records_count')
            ->orderBy('tags.name');
    }
}
