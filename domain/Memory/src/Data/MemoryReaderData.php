<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;
use Illuminate\Support\Str;

/**
 * A memory as the reader beside its list shows it, built from the model.
 */
final class MemoryReaderData extends RecordReaderData
{
    /**
     * The title length.
     */
    private const int TITLE_LENGTH = 80;

    /**
     * The memory with its text as its title, its status and its weight; a text too long for the title stands whole below.
     */
    public static function fromMemory(Memory $memory): RecordReaderData
    {
        $title = Str::limit($memory->text, self::TITLE_LENGTH);

        $reader = self::titled($title)
            ->withIcon(Icon::Bulb)
            ->withMeta(__('memory.from_memory.with_meta', ['number' => $memory->number]))
            ->withField(__('memory.reader_status'), $memory->status->label());

        if ($memory->status->isNot(MemoryStatus::Permanent)) {
            $reader = $reader->withField(__('memory.reader_weight'), (string) $memory->weight);
        }

        $isWhole = $title === $memory->text;

        if ($isWhole) {
            return $reader;
        }

        return $reader->withBody($memory->text);
    }
}
