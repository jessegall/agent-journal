<?php

declare(strict_types=1);

namespace Domain\Reminders\Data;

use App\Http\Data\RecordReaderData;
use Domain\Reminders\Models\Reminder;

/**
 * A reminder as the reader beside its list shows it, built from the model.
 */
final class ReminderReaderData extends RecordReaderData
{
    private const string READER_STATUS = 'Status';

    private const string READER_DUE = 'Due';

    /**
     * The reminder with its status and the time it is due.
     */
    public static function fromReminder(Reminder $reminder): RecordReaderData
    {
        return self::titled(__('reminders.from_reminder.title', ['number' => $reminder->number]))
            ->withSubtitle($reminder->title)
            ->withField(self::READER_STATUS, $reminder->status->value)
            ->withField(self::READER_DUE, $reminder->due_at->toIso8601String());
    }
}
