<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Dialogs\Contracts\PageDialog;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Http\Dialogs\CopyToolkitDialog;
use Domain\Toolkits\Http\Dialogs\EditToolkitDialog;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * What can be done with an entry: a toolkit is copied, and edited or removed when it was made here.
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

        $copy = self::opening(CopyToolkitDialog::class, __('core.frontend.words.copy'), $entry);
        $copyable = $actions->withPrimaryAction($copy);

        if ($entry->origin->isNot(EntryOrigin::Local)) {
            return $copyable;
        }

        return $copyable
            ->withPrimaryAction(self::opening(EditToolkitDialog::class, __('core.frontend.words.edit'), $entry))
            ->withDeleteAction(self::removal($entry));
    }

    /**
     * The action that takes the toolkit out of the list, at the version it was read at.
     */
    private static function removal(ToolkitEntry $entry): PageActionData
    {
        $label = __('core.frontend.words.remove');

        $values = [
            'version' => $entry->version,
            'notice' => __('toolkits.actions.removed'),
        ];

        return PageActionData::ofCommand($label, ArchiveToolkitEntryCommand::class, $entry->id, $values)
            ->withConfirm(__('toolkits.actions.remove_question', ['name' => $entry->name]));
    }

    /**
     * The action that opens a dialog of the toolkit.
     *
     * @param  class-string<PageDialog>  $dialog
     * @param  string  $label
     * @param  ToolkitEntry  $entry
     * @return PageActionData
     */
    private static function opening(string $dialog, string $label, ToolkitEntry $entry): PageActionData
    {
        return PageActionData::dialog($label, DialogReferenceData::forRecord($dialog, $entry->id));
    }
}
