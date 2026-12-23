<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * One change of a shared chat, numbered by the journal it happened in.
 */
final class ChangeData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly int $number,
        #[Max(32)]
        public readonly string $kind,
    ) {}
}
