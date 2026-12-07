<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Domain\Tasks\Exceptions\InvalidRecordIdList;
use Illuminate\Support\Str;

/**
 * Record ids in a chosen order, each once, at most 1,000. It has no cursor: it is the whole list.
 */
final readonly class OrderedRecordIdList
{
    public const int LARGEST = 1000;

    /**
     * @param  list<string>  $ids
     *
     * @throws InvalidRecordIdList
     */
    public function __construct(
        public array $ids,
    ) {
        if ($this->exceedsRecordLimit($ids)) {
            throw InvalidRecordIdList::tooMany(count($ids), self::LARGEST);
        }

        $unique = array_unique($ids);

        if ($this->hasDuplicateIds($unique, $ids)) {
            throw InvalidRecordIdList::repeated();
        }

        if (! self::hasOnlyUlids($ids)) {
            throw InvalidRecordIdList::notUlids();
        }
    }

    /** @param list<string> $ids */
    private static function hasOnlyUlids(array $ids): bool
    {
        return array_all($ids, fn (string $id) => Str::isUlid($id));
    }

    /** @param  array<array-key, mixed>  $ids */
    private function exceedsRecordLimit(array $ids): bool
    {
        return count($ids) > self::LARGEST;
    }

    /**
     * @param  array<array-key, mixed>  $unique
     * @param  array<array-key, mixed>  $ids
     */
    private function hasDuplicateIds(array $unique, array $ids): bool
    {
        return count($unique) !== count($ids);
    }
}
