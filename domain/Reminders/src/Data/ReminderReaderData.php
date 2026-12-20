<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Reminders\Models\Reminder;

/**
 * A reminder as the reader beside its list shows it, built from the model.
 */
final class ReminderReaderData extends RecordReaderData
{
    /**
     * The reminder with its status and the time it is due.
     */
    public static function fromReminder(Reminder $reminder): RecordReaderData
    {
        return self::titled(__('reminders.from_reminder.title', ['number' => $reminder->number]))
            ->withIcon(Icon::Reminder, $reminder->status->iconStatus())
            ->withSubtitle($reminder->title)
            ->withField(__('reminders.reader_status'), $reminder->status->label())
            ->withTimeField(__('reminders.reader_due'), $reminder->due_at);
    }
}
