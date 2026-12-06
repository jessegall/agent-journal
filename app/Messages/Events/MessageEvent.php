<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Messages\MessageEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about messages, inboxes and notifications: every event of that subject implements it, so a listener typed on it
 * receives them all.
 */
interface MessageEvent extends Event, MessageEntity {}
