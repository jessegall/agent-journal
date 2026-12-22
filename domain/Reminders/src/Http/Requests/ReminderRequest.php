<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Reminders\Models\Reminder;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one reminder.
 */
#[Scoped]
final class ReminderRequest extends RecordRequest
{
    /**
     * The reminder the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Reminder
    {
        return Reminder::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the reminder's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'reminder';
    }
}
