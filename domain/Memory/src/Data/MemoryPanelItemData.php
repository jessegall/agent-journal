<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\ListItemGroupData;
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
     * The statuses in the order their groups stand.
     */
    private const array GROUP_ORDER = [MemoryStatus::Permanent, MemoryStatus::Active, MemoryStatus::Faded];

    /**
     * The memory in the group of its status, with its number, and its weight below its text unless it is permanent.
     */
    public static function fromMemory(Memory $memory): PanelItemData
    {
        $status = $memory->status;

        $item = self::atRoute($memory->id, $memory->text, Icon::Bulb, 'memories.show')
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($memory)))
            ->inGroup(self::groupOf($status))
            ->withNumber($memory->number);

        if ($status->is(MemoryStatus::Permanent)) {
            return $item;
        }

        return $item->withLine(__('memory.list_item.from_memory.standing', ['weight' => $memory->weight]));
    }

    /**
     * The group a memory of the status stands in.
     */
    public static function groupOf(MemoryStatus $status): ListItemGroupData
    {
        return ListItemGroupData::ofStatus(
            $status,
            $status->label(),
            self::GROUP_ORDER,
            $status->is(MemoryStatus::Faded),
        );
    }
}
