<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Models\Memory;

/**
 * A memory's actions, in its list item's menu, built from the model.
 */
final class MemoryActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this memory?';

    private const string DELETED = 'Memory deleted.';

    /**
     * Deleting the memory, once it is confirmed.
     */
    public static function fromMemory(Memory $memory): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteMemoryCommand::class,
            $memory->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
