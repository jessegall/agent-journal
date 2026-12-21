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
        public int $number,
        public string $text,
        public int $weight,
        public bool $isRemoved,
    ) {}

    /**
     * The memory as the compaction left it.
     */
    public static function fromMemory(Memory $memory): self
    {
        return new self($memory->number, $memory->text, $memory->weight, $memory->status->is(MemoryStatus::Faded));
    }

    /**
     * What became of the memory, with its text.
     */
    public function toLine(): string
    {
        if ($this->isRemoved) {
            return __('memory.mark.faded_removed', ['memory' => $this->text]);
        }

        return __('memory.mark.faded_lowered', [
            'from' => $this->weight + 1,
            'to' => $this->weight,
            'memory' => $this->text,
        ]);
    }
}
