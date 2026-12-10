<?php

declare(strict_types=1);

namespace Domain\Memory\Dtos;

use App\Bus\Support\Validation\ValidationOnRead;
use Domain\Memory\Enums\MemoryWeightLimit;
use Domain\Memory\Models\Memory;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * The weight its owner gives one memory in a review: from nought, removed at the next compaction, to ten.
 *
 * @deprecated
 */
#[ValidationOnRead]
final class MemoryWeight extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Between(MemoryWeightLimit::Forgotten->value, MemoryWeightLimit::Heaviest->value)]
        public readonly int $weight,
    ) {}
}
