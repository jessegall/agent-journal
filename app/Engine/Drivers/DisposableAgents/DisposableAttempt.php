<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents;

use App\Engine\Data\JournalDto;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * One try whose tokens still have to be added to its account's week.
 */
final class DisposableAttempt extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $accountId,
        public readonly int $usedTokens,
        public readonly CarbonInterface $endedAt,
    ) {}
}
