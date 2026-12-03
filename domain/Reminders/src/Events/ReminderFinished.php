<?php

declare(strict_types=1);

namespace Domain\Reminders\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A reminder finished.
 */
final readonly class ReminderFinished implements ReminderEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $reminderId,
    ) {}
}
