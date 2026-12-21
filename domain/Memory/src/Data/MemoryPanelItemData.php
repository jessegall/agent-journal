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
    private const array GROUP_ORDER = [MemoryStatus::Active, MemoryStatus::Faded];

    /**
     * The memory in the group of its status, with its weight below its text and its number at the end.
     */
    public static function fromMemory(Memory $memory): PanelItemData
    {
        $status = $memory->status;
        $group = ListItemGroupData::ofStatus($status, $status->label(), self::GROUP_ORDER, $status->is(MemoryStatus::Faded));

        return self::atRoute($memory->id, $memory->text, Icon::Bulb, 'memories.show')
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($memory)))
            ->inGroup($group)
            ->withLine(__('memory.list_item.from_memory.standing', ['weight' => $memory->weight]))
            ->withNote((string) $memory->number);
    }
}
