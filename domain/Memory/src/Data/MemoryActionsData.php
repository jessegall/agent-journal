<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Http\Data\RecordActionsData;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Models\Memory;

/**
 * A memory's actions in its list item's menu and on its reader, built from the model.
 */
final class MemoryActionsData extends RecordActionsData
{
    /**
     * Deleting the memory, once it is confirmed.
     */
    public static function fromMemory(Memory $memory): self
    {
        return self::of([])->withDelete(DeleteMemoryCommand::class, $memory->id, __('memory.actions.delete_question'), __('memory.actions.deleted'));
    }
}
