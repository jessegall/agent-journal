<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about chats: their docks, reactions and run cards. Every event of the Chat domain implements it, so a
 * listener typed on it receives them all.
 *
 * @deprecated
 */
interface ChatEvent extends Event {}
