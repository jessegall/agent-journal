<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Who may hand messages over to an agent again: whoever may write in the chat they stand in.
 */
final readonly class TurnDeliveryPolicy
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Whether the actor may start the delivery again.
     */
    public function update(Actor $actor, TurnDelivery $delivery): bool
    {
        return $this->resumeIn($actor, $delivery->inbox_id);
    }

    /**
     * Whether the actor may start again what waits in the chat.
     */
    public function resumeIn(Actor $actor, string $inboxId): bool
    {
        return $this->inboxes->exists(InboxFilters::writableBy($actor)->only($inboxId));
    }
}
