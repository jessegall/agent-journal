<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Http\Data\RecordActionsData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * What can be done with an entry: a toolkit is copied, and edited when it was made here.
 */
final class ToolkitEntryActionsData extends RecordActionsData
{
    /**
     * The actions of a toolkit; none for a tool or an install step.
     */
    public static function fromToolkitEntry(ToolkitEntry $entry): self
    {
        $actions = self::of([]);

        if ($entry->type->isNot(EntryType::Toolkit)) {
            return $actions;
        }

        $copied = $actions->withPrimaryAction(ToolkitEditorData::action(ToolkitEditorData::COPY));

        if ($entry->origin->isNot(EntryOrigin::Local)) {
            return $copied;
        }

        return $copied->withPrimaryAction(ToolkitEditorData::action(ToolkitEditorData::EDIT));
    }
}
