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
        return self::titled($reminder->title)
            ->withIcon(Icon::Clock, $reminder->status->iconStatus())
            ->withMeta(__('reminders.from_reminder.title', ['number' => $reminder->number]))
            ->withField(__('reminders.reader_status'), $reminder->status->label())
            ->withTimeField(__('reminders.reader_due'), $reminder->due_at);
    }
}
