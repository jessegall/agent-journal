<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;

/**
 * A memory as an item of its list, built from the model.
 */
final class MemoryListItemData extends ListPageItemData
{
    /**
     * A memory as an item of the memories list, with its number, text and status.
     */
    public static function fromMemory(Memory $memory): ListPageItemData
    {
        $href = route('memories.show', $memory->id);
        $standing = $memory->status === MemoryStatus::Faded ? 'Faded' : "Weight {$memory->weight}";
        $line = "Memory {$memory->number} · {$standing}";

        return self::of($memory->id, $memory->text, Icon::Bulb, $href)->withLine($line);
    }
}
