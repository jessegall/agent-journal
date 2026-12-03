<?php

declare(strict_types=1);

namespace App\Inboxes\Queries;

use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorInboxQuery as ActorInboxResolverContract;
use App\Inboxes\Contracts\LabelledInbox;
use App\Inboxes\Models\Inbox;
use App\Support\ActorReference;

/**
 * An actor's own inbox is its personal inbox.
 */
final readonly class ActorInboxQuery implements ActorInboxResolverContract
{
    public function preferredFor(Actor $actor): LabelledInbox
    {
        return Inbox::findPersonalOf(ActorReference::of($actor));
    }
}
