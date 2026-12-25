<?php

declare(strict_types=1);

namespace Domain\Tags\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Attributes\FoundFirst;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Tags\Data\TagReaderData;
use Domain\Tags\Dto\TaggableType;
use Domain\Tags\Events\RecordsTagged;
use Domain\Tags\Events\RecordsUntagged;
use Domain\Tags\Events\TagEvent;
use Domain\Tags\Exceptions\TagRefused;
use Domain\Tags\Models\Concerns\Api\TagRelationApi;
use Domain\Tags\Resources\TagResource;
use Illuminate\Container\Container;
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
 * @property-read string|null $last_tagged_id
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> mostUsedFirst(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> openTo(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> usedIn(\Domain\Tags\Dto\TaggableType $taggable, \Illuminate\Database\Eloquent\Builder<covariant \Illuminate\Database\Eloquent\Model> $recordIds, string $chosenId)
 * @method static \App\Engine\Domains\ModelQuery<static> usedLastFirst(\App\Engine\Actors\Contracts\Actor $viewer)
 *
 * @mixin \Eloquent
 */
#[Table('tags')]
#[FoundFirst]
#[Searchable('name')]
#[ReloadSignal(TagEvent::class)]
final class Tag extends RootModel implements PrivateRecord, ReadableRecord, SearchableRecord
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
    public const int RECORDS_AT_ONCE = 100;

    /**
     * The most tags a record has.
     */
    public const int TAGS_PER_RECORD = 10;

    protected const string WORDS_COLUMN = 'name';

    // ----------[ Constructors ]----------

    /**
     * The tag that goes by the name, however it is spelled; a new one when there is none yet.
     */
    public static function named(Actor $actor, string $name): self
    {
        $key = self::keyOf($name);

        return self::query()->where('key', $key)->option()
            ->getOrCall(static fn (): self => self::create($actor, $name, $key));
    }

    /**
     * A new tag with the name as the actor wrote it.
     */
    private static function create(Actor $actor, string $name, string $key): self
    {
        $tag = new self();

        $tag->setActor($actor);

        $tag->name = $name;
        $tag->key = $key;

        $tag->save();

        return $tag;
    }

    // ----------[ Mutations ]----------

    /**
     * Puts the tag on the records that do not have it yet.
     *
     * @param  list<RecordReference>  $records
     * @param  Actor  $actor
     */
    public function putOn(array $records, Actor $actor): void
    {
        $has = $this->taggedRecords()->ofRecords($records)->get()->map->record();
        $new = array_filter($records, static fn (RecordReference $record): bool => ! $has->contains($record));

        self::assertRoomOn($new);

        foreach ($new as $record) {
            $this->createTaggedRecord($actor, $record);
        }

        $this->raise(new RecordsTagged($this->id));
    }

    /**
     * Takes the tag off the records.
     *
     * @param  list<RecordReference>  $records
     */
    public function takeOff(array $records): void
    {
        $this->taggedRecords()->ofRecords($records)->delete();

        $this->raise(new RecordsUntagged($this->id));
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
     * How many records the actor who acts now finds with the tag, in words.
     */
    public function countLine(): string
    {
        $viewer = Container::getInstance()->make(CurrentActor::class)->actor();

        return trans_choice('tags.landing.records', $this->taggedRecords()->shownTo($viewer)->count());
    }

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
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'tags.show', $this->name)->withLine(__('tags.search.line'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TagResource
    {
        return TagResource::from($this);
    }

    /**
     * What two spellings of one name share: its letters and digits without capitals, spaces, hyphens and underscores.
     */
    private static function keyOf(string $name): string
    {
        $key = mb_strtolower((string) preg_replace('/[\s\-_]+/u', '', $name));

        if (preg_match('/[\p{L}\p{N}]/u', $key) !== 1) {
            throw TagRefused::withoutWord();
        }

        return $key;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void
    {
        self::keepShown($query, $viewer);
    }

    /**
     * Keeps the tags with a record the viewer sees.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    private static function keepShown(Builder $query, Actor $viewer): void
    {
        $query->whereHas('taggedRecords', static fn (Builder $tagged): Builder => $tagged->scopes([
            'shownTo' => [$viewer],
        ]));
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the tags of one record, the one it got first in front.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function ofRecord(Builder $query, RecordReference $record): void
    {
        $tagged = TaggedRecord::queryUnder(self::query())->ofRecords([$record]);

        $query->joinSub($tagged, 'tagged', 'tagged.tag_id', '=', 'tags.id')
            ->select('tags.*')
            ->orderBy('tagged.id');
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
        $query->where(static function (Builder $open) use ($viewer): void {
            self::keepShown($open, $viewer);

            $open->orWhereDoesntHave('taggedRecords', static fn (Builder $tagged): Builder => $tagged->scopes([
                'ofExistingRecords',
            ]));
        });
    }

    /**
     * Keeps the tags with a record the viewer sees, the one with most of them first.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function mostUsedFirst(Builder $query, Actor $viewer): void
    {
        self::keepShown($query, $viewer);

        $query
            ->withCount(['taggedRecords' => static fn (Builder $tagged): Builder => $tagged->scopes([
                'shownTo' => [$viewer],
            ])])
            ->orderByDesc('tagged_records_count')
            ->orderBy('name');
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
        $inList = static fn (Builder $tagged): Builder => $tagged
            ->where('record_type', $taggable->type)
            ->whereIn('record_id', $recordIds);

        $query
            ->where(static fn (Builder $any): Builder => $any
                ->whereHas('taggedRecords', $inList)
                ->orWhere('id', $chosenId))
            ->withCount(['taggedRecords' => $inList])
            ->orderByDesc('tagged_records_count')
            ->orderBy('name');
    }

    /**
     * Keeps the tags the viewer finds something with, the one that was put on a record last in front.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function usedLastFirst(Builder $query, Actor $viewer): void
    {
        self::keepShown($query, $viewer);

        $query
            ->withMax(['taggedRecords as last_tagged_id' => static fn (Builder $tagged): Builder => $tagged->scopes([
                'shownTo' => [$viewer],
            ])], 'id')
            ->orderByDesc('last_tagged_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses one more tag on a record that has the most there can be.
     *
     * @param  array<array-key, RecordReference>  $records
     */
    private static function assertRoomOn(array $records): void
    {
        if ($records === []) {
            return;
        }

        $isAnyFull = TaggedRecord::queryUnder(self::query())
            ->ofRecords(array_values($records))
            ->groupBy('record_type', 'record_id')
            ->havingRaw('count(*) >= ?', [self::TAGS_PER_RECORD])
            ->toBase()
            ->select(['record_type', 'record_id'])
            ->exists();

        if ($isAnyFull) {
            throw TagRefused::full(self::TAGS_PER_RECORD);
        }
    }
}
