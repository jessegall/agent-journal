<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\RemindersStore;

/**
 * The request of a page about one reminder.
 */
final class ReminderRequest extends RecordRequest
{
    /**
     * The reminder the address names; not found when it does not exist.
     */
    public function record(): Reminder
    {
        return $this->makeStore(RemindersStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the reminder's id.
     */
    protected function routeParameter(): string
    {
        return 'reminder';
    }
}
