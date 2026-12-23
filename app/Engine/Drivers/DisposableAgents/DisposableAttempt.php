<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents;

use App\Engine\Data\JournalDto;
use Carbon\CarbonInterface;

/**
 * One try whose tokens still have to be added to its account's week.
 */
final class DisposableAttempt extends JournalDto
{
    public function __construct(
        public readonly string $id,
        public readonly string $accountId,
        public readonly int $usedTokens,
        public readonly CarbonInterface $endedAt,
    ) {}
}
