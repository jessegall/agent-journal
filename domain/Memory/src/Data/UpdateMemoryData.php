<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Domain\Memory\Enums\MemoryStatus;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a memory; a field left out is not changed.
 */
final class UpdateMemoryData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(400)]
        public readonly string|Optional $text = new Optional(),
        #[Between(0, 9)]
        public readonly int|Optional $weight = new Optional(),
        public readonly MemoryStatus|Optional $status = new Optional(),
    ) {}
}
