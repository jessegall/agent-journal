<?php

declare(strict_types=1);

namespace Domain\Delegation\Dto;

use App\Engine\Data\JournalDto;

/**
 * A job of several for which no child agent was started: its place in the list, counted from one, its role and why.
 */
final class RefusedJob extends JournalDto
{
    public function __construct(
        public readonly int $place,
        public readonly string $role,
        public readonly string $reason,
    ) {}
}
