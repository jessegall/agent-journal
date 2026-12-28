<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A child agent came to the chat that started it or one of its parents, so what is listed of them holds one more.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface StartedAgentAddedEvent extends StartedAgentWorkEvent {}
