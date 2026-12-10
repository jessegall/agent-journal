<?php

declare(strict_types=1);

namespace Domain\Reminders\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use Domain\Reminders\Concerns\ChangesReminderList;

/**
 * A reminder finished.
 *
 * @deprecated
 */
final readonly class ReminderFinished implements ClientUpdate, ListSubjectFact, ReminderEvent
{
    use ChangesReminderList;

    public function __construct(
        public string $reminderId,
    ) {}
}
