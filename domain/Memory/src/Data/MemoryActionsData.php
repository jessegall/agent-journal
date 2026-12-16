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
     * The one thing a user can do with a memory, which only agents write: delete it.
     */
    public static function fromMemory(Memory $memory): self
    {
        $question = __('memory.actions.delete_question');
        $notice = __('memory.actions.deleted');

        return self::of([])->withDelete(DeleteMemoryCommand::class, $memory->id, $question, $notice);
    }
}
