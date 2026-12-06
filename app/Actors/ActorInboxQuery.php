<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorInboxQuery as ActorInboxResolverContract;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Inboxes\Contracts\LabelledInbox;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * An actor's own inbox is the default inbox it names; an actor that names none has no inbox of its own.
 */
final readonly class ActorInboxQuery implements ActorInboxResolverContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxResolver $inbox,

    ) {}

    public function preferredFor(Actor $actor): LabelledInbox
    {
        if (! $actor instanceof DefaultInboxHolder) {
            throw InboxUnavailable::forActor($actor->actorId());
        }

        return $this->inbox->one($actor->defaultInboxId())->resolve();
    }
}
