<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Http\Data\RecordReaderData;
use Domain\Memory\Models\Memory;

/**
 * A memory as the reader beside its list shows it, built from the model.
 */
final class MemoryReaderData extends RecordReaderData
{
    private const string READER_STATUS = 'Status';

    private const string READER_WEIGHT = 'Weight';

    /**
     * The memory with its status, its weight and its text.
     */
    public static function fromMemory(Memory $memory): RecordReaderData
    {
        return self::titled(__('memory.from_memory.title', ['number' => $memory->number]))
            ->withField(self::READER_STATUS, $memory->status->value)
            ->withField(self::READER_WEIGHT, (string) $memory->weight)
            ->withBody($memory->text);
    }
}
