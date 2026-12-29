<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * What agents made at their work: how many records of each kind were deleted, and which stay with the reason.
 */
final class AgentWorkOutcome extends JournalDto
{
    /**
     * @param  array<string, int>  $records  how many, by their type
     * @param  array<string, string>  $kept  why a record stays, by its reference
     */
    public function __construct(
        public readonly array $records,
        public readonly array $kept = [],
    ) {}
}
