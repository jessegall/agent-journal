<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Models\ChatAccount;

/**
 * What is set for an account in a chat is turned off by the user of the account, and by who may change the chat.
 */
final readonly class ChatAccountPolicy
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Whether the actor may turn the account off in the chat.
     */
    public function update(Actor $actor, ChatAccount $chatAccount): bool
    {
        return $chatAccount->account->isOwnedBy($actor)
            || $this->inboxes->exists(InboxFilters::changeableBy($actor)->only($chatAccount->inbox_id));
    }
}
