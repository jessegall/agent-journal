<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An inbox got another name, so what shows its title says something else.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface InboxRenameEvent extends InboxEvent {}
