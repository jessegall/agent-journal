<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * The agent facts needed to decide whether it can take a goal.
 */
final class GoalCandidate extends JournalDto
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $accountId
     * @param  Option<string>  $parentId
     * @param  bool  $isNative
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $accountId,
        public readonly Option $parentId,
        public readonly bool $isNative,
    ) {}
}
