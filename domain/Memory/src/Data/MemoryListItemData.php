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
        $standing = self::standingOf($memory);

        $line = __('memory.list_item.from_memory.line', [
            'number' => $memory->number,
            'standing' => $standing,
        ]);

        return self::of($memory->id, $memory->text, Icon::Bulb, $href)->withLine($line);
    }

    /**
     * Where the memory stands: faded, permanent, or the weight it holds.
     */
    private static function standingOf(Memory $memory): string
    {
        if ($memory->status->is(MemoryStatus::Faded)) {
            return __('memory.card.from_memory.faded');
        }

        if ($memory->status->is(MemoryStatus::Permanent)) {
            return $memory->status->label();
        }

        return __('memory.list_item.from_memory.standing', ['weight' => $memory->weight]);
    }
}
