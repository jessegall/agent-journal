<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Memory\Models\Memory;

/**
 * A memory as the reader beside its list shows it, built from the model.
 */
final class MemoryReaderData extends RecordReaderData
{
    /**
     * The memory with its status, its weight and its text.
     */
    public static function fromMemory(Memory $memory): RecordReaderData
    {
        return self::titled(__('memory.from_memory.title', ['number' => $memory->number]))
            ->withIcon(Icon::Bulb)
            ->withField(__('memory.reader_status'), $memory->status->value)
            ->withField(__('memory.reader_weight'), (string) $memory->weight)
            ->withBody($memory->text);
    }
}
