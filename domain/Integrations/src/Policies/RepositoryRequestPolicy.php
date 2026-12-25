<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Models\RepositoryRequest;

/**
 * What the user of an account is asked for a chat is seen by who sees the chat, and answered by that user alone.
 */
final readonly class RepositoryRequestPolicy
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Whether the actor may see that something is asked.
     */
    public function view(Actor $actor, RepositoryRequest $request): bool
    {
        return $this->update($actor, $request)
            || $this->inboxes->exists(InboxFilters::visibleTo($actor)->only($request->inbox_id));
    }

    /**
     * Whether the actor may answer.
     */
    public function update(Actor $actor, RepositoryRequest $request): bool
    {
        return $request->account->isOwnedBy($actor);
    }
}
