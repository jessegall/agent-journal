<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\States\Contracts\Events\Event;
use Domain\Chat\ChatEntity;

/**
 * A fact about chats: their docks, reactions and run cards. Every event of the Chat domain implements it, so a
 * listener typed on it receives them all.
 */
interface ChatEvent extends ChatEntity, Event {}
