<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Records\RecordReference;
use Domain\Tags\Exceptions\TagRefused;
use Domain\Tags\Models\Tag;
use Domain\Tags\Models\TaggedRecord;
use Domain\Tags\Resources\TagResource;

/**
 * Reads which records a tag still has to be put on, and refuses one that has the most tags there can be.
 */
final readonly class UntaggedRecordReader
{
    /**
     * The records without the tag, in their order.
     *
     * @param  TagResource  $tag
     * @param  list<RecordReference>  $records
     * @return list<RecordReference>
     */
    public function recordsWithout(TagResource $tag, array $records): array
    {
        $tagged = TaggedRecord::queryUnder(Tag::query()->whereKey($tag->id))
            ->forRecords($records)
            ->get()
            ->map(static fn (TaggedRecord $one): string => $one->record()->toText());

        $untagged = array_filter(
            $records,
            static fn (RecordReference $record): bool => $tagged->doesntContain($record->toText()),
        );

        self::assertNotFull(array_values($untagged));

        return array_values($untagged);
    }

    /**
     * Refuses one more tag on a record that has the most there can be.
     *
     * @param  list<RecordReference>  $records
     */
    private static function assertNotFull(array $records): void
    {
        if ($records === []) {
            return;
        }

        $full = TaggedRecord::queryUnder(Tag::query())->forRecords($records)->withTagsPerRecord(Tag::RECORD_TAG_LIMIT);

        if ($full->toBase()->exists()) {
            throw TagRefused::full(Tag::RECORD_TAG_LIMIT);
        }
    }
}
