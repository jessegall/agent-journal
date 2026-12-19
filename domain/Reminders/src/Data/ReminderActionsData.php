<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Carbon\CarbonImmutable;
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
     * Marking a waiting reminder done, snoozing it or changing when it is due, then deleting it once it is confirmed.
     */
    public static function fromReminder(Reminder $reminder): self
    {
        return self::withMarkDone($reminder)
            ->withForm(__('reminders.actions.edit_due'), self::dueFormOf($reminder))
            ->withDelete(DeleteReminderCommand::class, $reminder->id, __('reminders.actions.delete_question'), __('reminders.actions.deleted'));
    }

    /**
     * The form that changes when the reminder is due, filled with when it is due now.
     */
    private static function dueFormOf(Reminder $reminder): CreationFormData
    {
        $address = ReaderActionAddress::of(UpdateReminderCommand::class, $reminder->id);
        $due = $reminder->due_at->format('Y-m-d H:i');

        $fields = [
            CreationFieldData::text('dueAt', __('reminders.creation_forms.label.due'), __('reminders.creation_forms.placeholder.due'), Option::fromValue($due)),
        ];

        return CreationFormData::of(DialogReferenceData::to(UpdateReminderCommand::class), __('reminders.actions.edit_due'), $fields, __('reminders.actions.save_due'), $address);
    }

    /**
     * The actions with Mark done as the main one, and Snooze an hour, while the reminder waits.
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

        $snooze = [
            'dueAt' => CarbonImmutable::now()->addHour()->toIso8601String(),
            'notice' => __('reminders.actions.snoozed'),
        ];

        return $actions
            ->withPrimaryAction(PageActionData::ofCommand(__('reminders.actions.mark_done'), UpdateReminderCommand::class, $reminder->id, $values))
            ->withAction(PageActionData::ofCommand(__('reminders.actions.snooze'), UpdateReminderCommand::class, $reminder->id, $snooze));
    }
}
