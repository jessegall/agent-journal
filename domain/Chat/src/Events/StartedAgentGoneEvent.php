<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A child agent left the chat that started it or one of its parents, so there is no state of it to show any more.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface StartedAgentGoneEvent extends StartedAgentWorkEvent {}
