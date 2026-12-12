<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Models\Reminder;

/**
 * A reminder's actions, in its list item's menu, built from the model.
 */
final class ReminderActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this reminder?';

    private const string DELETED = 'Reminder deleted.';

    /**
     * Deleting the reminder, once it is confirmed.
     */
    public static function fromReminder(Reminder $reminder): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteReminderCommand::class,
            $reminder->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
