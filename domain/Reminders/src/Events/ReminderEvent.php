<?php

declare(strict_types=1);

namespace Domain\Reminders\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a reminder.
 */
interface ReminderEvent extends BusMessage {}
