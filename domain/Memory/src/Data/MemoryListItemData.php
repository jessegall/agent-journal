<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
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
        $standing = $memory->status === MemoryStatus::Faded ? 'Faded' : __('memory.list_item.from_memory.standing', ['weight' => $memory->weight]);
        $line = __('memory.list_item.from_memory.line', ['number' => $memory->number, 'standing' => $standing]);

        return self::of($memory->id, $memory->text, Icon::Bulb, $href)->withLine($line);
    }
}
