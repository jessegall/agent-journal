<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Dtos\Support;

/**
 * The assignments of any of these records, their ids listed by record type, at most this many.
 *
 * @deprecated
 */
final readonly class RecordAssignmentSelection
{
    /**
     * @param  array<string, list<string>>  $idsByType
     */
    public function __construct(
        public array $idsByType,
        public int $limit,
    ) {}
}
