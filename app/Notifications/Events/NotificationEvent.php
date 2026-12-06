<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Notifications\NotificationEntity;
use App\States\Contracts\Events\Event;

/**
 * Something happened to a notification or its receipt.
 */
interface NotificationEvent extends Event, NotificationEntity {}
