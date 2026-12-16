<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Enums\ReminderStatus;
use Domain\Reminders\Models\Reminder;

/**
 * A reminder's actions in its list item's menu and on its reader, built from the model.
 */
final class ReminderActionsData extends RecordActionsData
{
    /**
     * Marking a waiting reminder done, then deleting it once it is confirmed.
     */
    public static function fromReminder(Reminder $reminder): self
    {
        return self::withMarkDone($reminder)
            ->withDelete(DeleteReminderCommand::class, $reminder->id, __('reminders.actions.delete_question'), __('reminders.actions.deleted'));
    }

    /**
     * The actions with Mark done as the main one while the reminder waits.
     */
    private static function withMarkDone(Reminder $reminder): self
    {
        $actions = self::of([]);

        if ($reminder->status->isNot(ReminderStatus::Waiting)) {
            return $actions;
        }

        $values = [
            'status' => ReminderStatus::Done,
            'notice' => __('reminders.actions.marked_done'),
        ];

        return $actions->withPrimaryAction(PageActionData::ofCommand(__('reminders.actions.mark_done'), UpdateReminderCommand::class, $reminder->id, $values));
    }
}
