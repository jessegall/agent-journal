<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use Domain\Tags\Dto\TaggableType;
use Domain\Tags\Models\Tag;
use Domain\Tags\Models\TaggedRecord;

/**
 * Reads the records with a tag that a viewer sees, the newest of a sort first.
 */
final readonly class TagContentReader
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * A page of the records of the sort, each as search shows it.
     *
     * @param  string  $tagId
     * @param  TaggableType  $type
     * @param  Actor  $viewer
     * @param  int  $limit  how many a page holds
     * @param  int  $page
     * @return list<SearchHit>
     */
    public function hitsOf(string $tagId, TaggableType $type, Actor $viewer, int $limit, int $page = 1): array
    {
        return $this->recordsOf($tagId, $type, $viewer)
            ->scopes(['newestNumberFirst'])
            ->forPage($page, $limit)
            ->get()
            ->map(self::hitOf(...))
            ->values()
            ->all();
    }

    /**
     * The record as search shows it.
     */
    private static function hitOf(RootModel&SearchableRecord $record): SearchHit
    {
        return $record->searchHit();
    }

    /**
     * The records of the sort with the tag, in no order.
     *
     * @param  string  $tagId
     * @param  TaggableType  $type
     * @param  Actor  $viewer
     * @return ModelQuery<covariant RootModel>
     */
    private function recordsOf(string $tagId, TaggableType $type, Actor $viewer): ModelQuery
    {
        $tagged = TaggedRecord::queryUnder(Tag::query()->whereKey($tagId))->forType($type->type);

        return $this->records->queryShownTo($type->model, $viewer)->whereIn('id', $tagged->select('record_id'));
    }
}
