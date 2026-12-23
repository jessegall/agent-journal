<?php

declare(strict_types=1);

namespace Domain\Reminders\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Reminders\Commands\FireReminder\FireReminderCommand;
use Domain\Reminders\Models\Reminder;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Fires every reminder whose time has come, also one that came while the journal was off.
 */
#[RunEvery(1)]
final class FireDueReminders implements BusMessage, ShouldQueue
{
    /**
     * The most reminders one minute fires; the rest follow in the next.
     */
    private const int MOST = 50;

    /**
     * Fires one round of the reminders that are due, the earliest first.
     */
    public function handle(CommandBus $commands): void
    {
        foreach (Reminder::query()->due(now())->oldest('due_at')->limit(self::MOST)->pluck('id') as $reminderId) {
            $commands->dispatch(new FireReminderCommand($reminderId));
        }
    }
}
