<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Dto;

use App\Engine\Data\JournalDto;
use Carbon\CarbonInterface;

/**
 * Which measurement of tokens this is and when it was made: the same key is counted once.
 */
final class UsageReceipt extends JournalDto
{
    public function __construct(
        public readonly string $key,
        public readonly CarbonInterface $measuredAt,
    ) {}
}
