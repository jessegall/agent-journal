<?php

declare(strict_types=1);

namespace App\Support\Concerns;

use App\Actors\ActorReference;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Messages\Contracts\MessageParticipant;
use App\Messages\Contracts\MessageReceiver;
use App\Resolvers\Inboxes\InboxResolver;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An actor model's side of messages: it is named by its actor type and id, attached to inboxes through its
 * memberships, and receives in the forwarding inbox it is attached to, otherwise in its default inbox.
 *
 * @phpstan-require-implements DefaultInboxHolder
 * @phpstan-require-implements MessageParticipant
 * @phpstan-require-implements MessageReceiver
 */
trait ParticipatesInMessages
{
    public function participantType(): string
    {
        return $this->actorType();
    }

    public function participantId(): string
    {
        return $this->actorId();
    }

    /**
     * @return HasMany<InboxMember, $this>
     */
    public function inboxMemberships(): HasMany
    {
        return $this->hasMany(InboxMember::class, 'actor_id')->where('actor_type', $this->actorType());
    }

    public function inbox(): Inbox
    {
        $identity = ActorReference::of($this);

        return Inbox::query()->forwarding()->attachedTo($identity)->oldestFirst()->first()
            ?? InboxResolver::byId($this->defaultInboxId())->one()->resolve();
    }
}
