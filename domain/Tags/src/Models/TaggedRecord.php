<?php

declare(strict_types=1);

namespace Domain\Tags\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Records\RecordReference;
use Domain\Tags\Models\Concerns\Api\TaggedRecordRelationApi;
use Domain\Tags\Resources\TaggedRecordResource;
use Domain\Tags\Support\ShownRecordFilter;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Override;

/**
 * One record that has a tag.
 *
 * @property string $id
 * @property string $tag_id
 * @property string $actor_id
 * @property string $record_type
 * @property string $record_id
 * @property Carbon $created_at
 * @property-read Tag $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> countedByTag()
 * @method static \App\Engine\Domains\ModelQuery<static> countedByTagAndType()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> forExistingRecords()
 * @method static \App\Engine\Domains\ModelQuery<static> forRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecords(list<\App\Engine\Records\RecordReference> $records)
 * @method static \App\Engine\Domains\ModelQuery<static> forType(string $type)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> shownTo(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> withTag(\Domain\Tags\Models\Tag $tag)
 * @method static \App\Engine\Domains\ModelQuery<static> withTagsPerRecord(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutTag(\Domain\Tags\Models\Tag $tag)
 *
 * @mixin \Eloquent
 */
#[Table('tagged_records')]
final class TaggedRecord extends ChildModel
{
    use BelongsToOneActor;
    use TaggedRecordRelationApi;

    public const string|null UPDATED_AT = null;

    // ----------[ Constructors ]----------

    /**
     * Made only by its tag.
     */
    public static function create(Tag $tag, Actor $actor, RecordReference $record): self
    {
        $tagged = new self();

        $tagged->setActor($actor);
        $tagged->setTag($tag);

        $tagged->record_type = $record->type;
        $tagged->record_id = $record->id;

        $tagged->save();

        return $tagged;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Tag, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Tag::class, 'tag_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TaggedRecordResource
    {
        return TaggedRecordResource::from($this);
    }

    /**
     * The record that has the tag.
     */
    public function record(): RecordReference
    {
        return new RecordReference($this->record_type, $this->record_id);
    }

    // ----------[ Internals ]----------

    /**
     * Limits the query to the rows of one record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    private static function limitToRecord(Builder $query, RecordReference $record): void
    {
        $query->scopes(['forRecord' => [$record]]);
    }

    /**
     * Limits the query to the rows of the tag about the same record as the row outside it.
     */
    private static function limitToHeldWith(QueryBuilder $held, Tag $tag): void
    {
        $held->from('tagged_records', 'held')
            ->where('held.tag_id', $tag->id)
            ->whereColumn('held.record_type', 'tagged_records.record_type')
            ->whereColumn('held.record_id', 'tagged_records.record_id');
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the rows whose record the viewer may see.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function shownTo(Builder $query, Actor $viewer): void
    {
        Container::getInstance()->make(ShownRecordFilter::class)->limitToViewer($query, $viewer);
    }

    /**
     * Keeps the rows whose record is still there.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forExistingRecords(Builder $query): void
    {
        Container::getInstance()->make(ShownRecordFilter::class)->limitToExisting($query);
    }

    /**
     * Keeps the rows of one sort of record.
     *
     * @param  Builder<self>  $query
     * @param  string  $type
     */
    #[Scope]
    protected function forType(Builder $query, string $type): void
    {
        $query->where('record_type', $type);
    }

    /**
     * Keeps the rows of one record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function forRecord(Builder $query, RecordReference $record): void
    {
        $query->where('record_type', $record->type)->where('record_id', $record->id);
    }

    /**
     * Keeps the rows whose record has the tag too.
     *
     * @param  Builder<self>  $query
     * @param  Tag  $tag
     */
    #[Scope]
    protected function withTag(Builder $query, Tag $tag): void
    {
        $query->whereExists(self::limitToHeldWith(?, $tag));
    }

    /**
     * Keeps the rows whose record does not have the tag.
     *
     * @param  Builder<self>  $query
     * @param  Tag  $tag
     */
    #[Scope]
    protected function withoutTag(Builder $query, Tag $tag): void
    {
        $query->whereNotExists(self::limitToHeldWith(?, $tag));
    }

    /**
     * Keeps the rows of these records.
     *
     * @param  Builder<self>  $query
     * @param  list<RecordReference>  $records
     */
    #[Scope]
    protected function forRecords(Builder $query, array $records): void
    {
        $query->where(static function (Builder $any) use ($records): void {
            foreach ($records as $record) {
                $any->orWhere(self::limitToRecord(?, $record));
            }
        });
    }

    /**
     * Counts the rows of each tag, with the newest of them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function countedByTag(Builder $query): void
    {
        $query->select('tag_id')
            ->selectRaw('count(*) as tagged_records_count, max(id) as last_tagged_id')
            ->groupBy('tag_id');
    }

    /**
     * Counts the rows of each tag for each sort of record.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function countedByTagAndType(Builder $query): void
    {
        $query->select(['tag_id', 'record_type'])
            ->selectRaw('count(*) as total')
            ->groupBy('tag_id', 'record_type');
    }

    /**
     * Keeps the records with this many tags or more, each once.
     *
     * @param  Builder<self>  $query
     * @param  int  $count
     */
    #[Scope]
    protected function withTagsPerRecord(Builder $query, int $count): void
    {
        $query->select(['record_type', 'record_id'])
            ->groupBy('record_type', 'record_id')
            ->havingRaw('count(*) >= ?', [$count]);
    }
}
