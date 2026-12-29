<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use Carbon\CarbonImmutable;

/**
 * A request to the host that is not done yet: its line and when it was made or taken.
 */
final class PendingRequest extends JournalDto
{
    public function __construct(
        public readonly string $text,
        public readonly CarbonImmutable $at,
    ) {}
}
