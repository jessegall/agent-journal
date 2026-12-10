<?php

declare(strict_types=1);

namespace Domain\Reminders\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use Domain\Reminders\Concerns\ChangesReminderList;

/**
 * A reminder was made or moved to another time, so the reminders list shows it again.
 *
 * @deprecated
 */
final readonly class ReminderChanged implements ClientUpdate, ListSubjectFact, ReminderEvent
{
    use ChangesReminderList;

    public function __construct(
        public string $reminderId,
    ) {}
}
