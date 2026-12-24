<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Data\JournalData;
use Domain\Memory\Dto\FadedMemory;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A memory in the dialog of the mark that says it faded: its number and text, what became of it and the way to it.
 */
#[TypeScript]
final class FadedMemoryData extends JournalData
{
    public function __construct(
        public readonly int $number,
        public readonly string $text,
        public readonly string $line,
        public readonly string $href,
    ) {}

    /**
     * The memory as the compaction left it.
     */
    public static function fromFadedMemory(FadedMemory $memory): self
    {
        if ($memory->isRemoved) {
            $line = __('memory.mark.removed_from');
        } else {
            $line = __('memory.mark.faded_from', [
                'from' => $memory->weight + 1,
                'to' => $memory->weight,
            ]);
        }

        return new self($memory->number, $memory->text, $line, route('memories.show', $memory->id));
    }
}
