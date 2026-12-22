<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Memory\Enums\MemoryStatus;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a memory; a field left out is not changed.
 */
final class UpdateMemoryData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(1000)]
        public readonly string|Optional $text = new Optional(),
        #[Between(0, 9)]
        public readonly int|Optional $weight = new Optional(),
        public readonly MemoryStatus|Optional $status = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $text = new Optional(),
        int|Optional $weight = new Optional(),
        MemoryStatus|Optional $status = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
