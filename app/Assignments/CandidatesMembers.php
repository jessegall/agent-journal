<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Assignments\Enums\CandidatesMembersType;
use App\Assignments\Exceptions\InvalidRecordIds;
use App\Support\OrderedRecordIds;

/**
 * The records candidates holds: every record of its type, or the listed ids in their order, each once and at most 1,000.
 */
final readonly class CandidatesMembers
{
    private function __construct(
        public CandidatesMembersType $type,
        public OrderedRecordIds $ids,
    ) {}

    public static function all(): self
    {
        return new self(CandidatesMembersType::All, new OrderedRecordIds([]));
    }

    /**
     * @param  list<string>  $ids
     *
     * @throws InvalidRecordIds
     */
    public static function ordered(array $ids): self
    {
        return new self(CandidatesMembersType::Ordered, new OrderedRecordIds($ids));
    }
}
