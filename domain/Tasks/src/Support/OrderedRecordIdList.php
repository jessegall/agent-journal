<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Support\IdList;
use Domain\Tasks\Exceptions\InvalidRecordIdList;
use Illuminate\Support\Str;

/**
 * Record ids in a chosen order, each once, at most 1,000. It has no cursor: it is the whole list.
 *
 * @deprecated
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

    /**
     * @param  string|list<string>  ...$ids
     */
    private static function hasOnlyUlids(array|string ...$ids): bool
    {
        $flatIds = IdList::flatten($ids);

        return array_all($flatIds, fn (string $id) => Str::isUlid($id));
    }

    /**
     * @param  string|list<string>  ...$ids
     */
    private function exceedsRecordLimit(array|string ...$ids): bool
    {
        $flatIds = IdList::flatten($ids);

        return count($flatIds) > self::LARGEST;
    }

    /**
     * @param  array<array-key, mixed>  $unique
     * @param  array<array-key, mixed>  $ids
     */
    private function hasDuplicateIds(array $unique, array|string ...$ids): bool
    {
        $flatIds = IdList::flatten($ids);

        return count($unique) !== count($flatIds);
    }
}
