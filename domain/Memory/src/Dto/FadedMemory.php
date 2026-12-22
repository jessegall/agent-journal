<?php

declare(strict_types=1);

namespace Domain\Memory\Dto;

use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;

/**
 * A memory right after a compaction took a weight from it, or removed it.
 */
final readonly class FadedMemory
{
    public function __construct(
        public string $id,
        public int $number,
        public string $text,
        public int $weight,
        public bool $isRemoved,
    ) {}

    /**
     * The memory a mark kept in its content.
     *
     * @param  array{id: string, number: int, text: string, weight: int, isRemoved: bool}  $kept
     * @return self
     */
    public static function fromMark(array $kept): self
    {
        return new self($kept['id'], $kept['number'], $kept['text'], $kept['weight'], $kept['isRemoved']);
    }

    /**
     * The memory as the compaction left it.
     */
    public static function fromMemory(Memory $memory): self
    {
        return new self(
            $memory->id,
            $memory->number,
            $memory->text,
            $memory->weight,
            $memory->status->is(MemoryStatus::Faded),
        );
    }
}
