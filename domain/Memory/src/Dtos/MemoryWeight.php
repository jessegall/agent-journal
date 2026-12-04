<?php

declare(strict_types=1);

namespace Domain\Memory\Dtos;

use App\Bus\Support\Validation\ValidationOnRead;
use Domain\Memory\Models\Memory;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * The weight its owner gives one memory in a review: from nought, removed at the next compaction, to ten.
 */
#[ValidationOnRead]
final class MemoryWeight extends Dto
{
    /**
     * The weight that removes a memory at the next compaction.
     */
    public const int FORGOTTEN = Memory::FORGOTTEN;

    /**
     * The most a memory weighs.
     */
    public const int HEAVIEST = Memory::HEAVIEST;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Between(self::FORGOTTEN, self::HEAVIEST)]
        public readonly int $weight,
    ) {}
}
