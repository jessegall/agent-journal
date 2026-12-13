<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Http\Data\RecordActionsData;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Models\Reminder;

/**
 * A reminder's actions in its list item's menu and on its reader, built from the model.
 */
final class ReminderActionsData extends RecordActionsData
{
    /**
     * Deleting the reminder, once it is confirmed.
     */
    public static function fromReminder(Reminder $reminder): self
    {
        return self::of([])
            ->withDelete(DeleteReminderCommand::class, $reminder->id, __('reminders.actions.delete_question'), __('reminders.actions.deleted'));
    }
}
