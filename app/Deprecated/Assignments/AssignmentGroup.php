<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments;

use App\Deprecated\Assignments\Exceptions\AssignmentGroupTooLarge;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * The records one batch command covers: its root and every record under it that its owner collected, the root once
 * and each record once, at most 1,000 in all.
 *
 * @deprecated
 */
final readonly class AssignmentGroup
{
    public const int LARGEST = 1000;

    /**
     * @param  list<RecordIdentity>  $records  the root first, then each record once
     */
    private function __construct(
        public RecordIdentity $root,
        public array $records,
    ) {}

    /**
     * The group of the root and the records, each once.
     *
     * @param  list<RecordIdentity>  $records
     *
     * @throws AssignmentGroupTooLarge
     */
    public static function of(RecordIdentity $root, array $records): self
    {
        $unique = [$root];

        foreach ($records as $record) {
            if (! self::holds($unique, $record)) {
                $unique[] = $record;
            }
        }

        if (self::exceedsMemberLimit($unique)) {
            throw AssignmentGroupTooLarge::for(count($unique));
        }

        return new self($root, $unique);
    }

    /**
     * @param  list<RecordIdentity>  $records
     */
    private static function holds(array $records, RecordIdentity $record): bool
    {
        foreach ($records as $kept) {
            if ($kept->isSameAs($record)) {
                return true;
            }
        }

        return false;
    }

    /** @param  array<array-key, mixed>  $unique */
    private static function exceedsMemberLimit(array $unique): bool
    {
        return count($unique) > self::LARGEST;
    }
}
