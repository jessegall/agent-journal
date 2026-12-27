<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use App\Http\Menus\RecordMenu;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;

/**
 * A memory as an item of the Memories tab beside a chat, built from the model.
 */
final class MemoryPanelItemData extends PanelItemData
{
    /**
     * The memory in the group of its status, with its number, and its weight below its text unless it is permanent.
     */
    public static function fromMemory(Memory $memory): PanelItemData
    {
        $status = $memory->status;

        $item = self::atRoute($memory->id, $memory->text, Icon::Bulb, 'memories.show')
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($memory)))
            ->inGroup($status->group())
            ->endedWhen($status->is(MemoryStatus::Faded))
            ->withNumber($memory->number);

        if ($status->is(MemoryStatus::Permanent)) {
            return $item;
        }

        return $item->withLine(__('memory.standing.weight', ['weight' => $memory->weight]));
    }
}
