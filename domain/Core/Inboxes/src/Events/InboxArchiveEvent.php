<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An inbox went in the archive or came out of it, so the viewer can no longer or again write in it.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface InboxArchiveEvent extends InboxEvent {}
