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
        if (count($ids) > self::LARGEST) {
            throw InvalidRecordIdList::tooMany(count($ids), self::LARGEST);
        }

        $unique = array_unique($ids);

        if (count($unique) !== count($ids)) {
            throw InvalidRecordIdList::repeated();
        }

        if (! array_all($ids, fn (string $id) => Str::isUlid($id))) {
            throw InvalidRecordIdList::notUlids();
        }
    }
}
