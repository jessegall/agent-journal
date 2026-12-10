<?php

declare(strict_types=1);

namespace Domain\Notifications\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a notification.
 */
interface NotificationEvent extends BusMessage {}
