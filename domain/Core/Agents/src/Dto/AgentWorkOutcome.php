<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * What agents made at their work: how many records of each kind are there or were deleted, and which stay with the reason.
 */
final class AgentWorkOutcome extends JournalDto
{
    /**
     * @param  bool  $isDeleted  whether they were deleted, or only counted
     * @param  array<string, int>  $records  how many, by their type
     * @param  array<string, string>  $kept  why a record stays, by its reference
     */
    public function __construct(
        public readonly bool $isDeleted,
        public readonly array $records,
        public readonly array $kept = [],
    ) {}
}
