<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use Closure;
use Domain\Tags\Dto\TaggableType;
use Domain\Tags\Models\Tag;
use Domain\Tags\Models\TaggedRecord;
use Illuminate\Database\Eloquent\Builder;

/**
 * Keeps the tagged records a viewer may see, without those that are gone, hidden or of a sort whose domain is off.
 */
final readonly class ShownRecordFilter
{
    public function __construct(private TaggableTypeReader $types, private RecordTypeRegistry $records) {}

    /**
     * Keeps the tagged records the viewer may see.
     *
     * @param  Builder<TaggedRecord>  $tagged
     * @param  Actor  $viewer
     */
    public function limitToViewer(Builder $tagged, Actor $viewer): void
    {
        $this->limitTo(
            $tagged,
            fn (TaggableType $type): ModelQuery => $this->records->queryShownTo($type->model, $viewer),
        );
    }

    /**
     * Keeps the tagged records that are still there, whoever may see them.
     *
     * @param  Builder<TaggedRecord>  $tagged
     */
    public function limitToExisting(Builder $tagged): void
    {
        $this->limitTo($tagged, static fn (TaggableType $type): ModelQuery => $type->model::query());
    }

    /**
     * Keeps the tagged records the query of their sort finds.
     *
     * @param  Builder<TaggedRecord>  $tagged
     * @param  Closure(TaggableType): ModelQuery<covariant RootModel>  $recordsOf
     */
    private function limitTo(Builder $tagged, Closure $recordsOf): void
    {
        $types = $this->types->all();

        if ($types === []) {
            $tagged->whereIn('record_type', []);
        }

        $tagged->where(self::limitToAny(?, $types, $recordsOf));
    }

    /**
     * Keeps the tagged records one of the sorts finds.
     *
     * @param  Builder<TaggedRecord>  $any
     * @param  list<TaggableType>  $types
     * @param  Closure(TaggableType): ModelQuery<covariant RootModel>  $recordsOf
     */
    private static function limitToAny(Builder $any, array $types, Closure $recordsOf): void
    {
        foreach ($types as $type) {
            $records = $recordsOf($type);

            // Only the records that have a tag are looked at, never every record of the sort.
            FoundByAny::keep($records, [
                TaggedRecord::queryUnder(Tag::query())->forType($type->type)->select('record_id')->toBase(),
            ]);

            $recordIds = $records->select('id');

            $any->orWhere(static fn (Builder $ofType): Builder => $ofType
                ->where('record_type', $type->type)
                ->whereIn('record_id', $recordIds));
        }
    }
}
