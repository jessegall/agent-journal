<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Tags\Dto\TaggableType;
use Domain\Tags\Exceptions\TagRefused;

/**
 * Reads the records a tag is put on or taken off, and refuses those that take none or that the actor does not find.
 */
final readonly class TaggableRecordReader
{
    public function __construct(private TaggableTypeReader $types, private RecordTypeRegistry $records) {}

    /**
     * The records the texts name, each once.
     *
     * @param  list<string>  $texts
     * @param  Actor  $actor
     * @return list<RecordReference>
     */
    public function recordsOf(array $texts, Actor $actor): array
    {
        $idsByType = [];

        foreach (array_unique($texts) as $text) {
            $reference = $this->records->referenceOf($text);

            $idsByType[$reference->type][] = $reference->id;
        }

        $found = [];

        foreach ($idsByType as $type => $ids) {
            $taggable = $this->types->find($type)->getOrThrow(TagRefused::takesNone($this->types->all()));

            array_push($found, ...$this->shownOf($taggable, $ids, $actor));
        }

        return $found;
    }

    /**
     * The records of one sort with these ids, refused when the actor does not find one of them.
     *
     * @param  TaggableType  $taggable
     * @param  list<string>  $ids
     * @param  Actor  $actor
     * @return list<RecordReference>
     */
    private function shownOf(TaggableType $taggable, array $ids, Actor $actor): array
    {
        $shownIds = $this->records->queryShownTo($taggable->model, $actor)->whereKey($ids)->textsOf('id');

        if (count($shownIds) < count($ids)) {
            throw TagRefused::recordGone();
        }

        return array_map(static fn (string $id): RecordReference => new RecordReference($taggable->type, $id), $ids);
    }
}
