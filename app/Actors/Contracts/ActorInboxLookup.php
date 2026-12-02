<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

use App\Inboxes\Contracts\LabelledInbox;
use App\Messages\Exceptions\InboxUnavailable;

/**
 * The inbox an actor prefers to receive messages at.
 */
interface ActorInboxLookup
{
    /**
     * @throws InboxUnavailable
     */
    public function preferredFor(Actor $actor): LabelledInbox;
}
