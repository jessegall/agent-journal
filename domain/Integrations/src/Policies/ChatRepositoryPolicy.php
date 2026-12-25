<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Models\ChatRepository;

/**
 * A repository is taken off the list of a chat by who put it there and by who may change the chat, and put back by who put
 * it there or took it off.
 */
final readonly class ChatRepositoryPolicy
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Whether the actor may ask somebody else for the account the repository needs.
     */
    public function use(Actor $actor, ChatRepository $repository): bool
    {
        return $this->inboxes->exists(InboxFilters::writableBy($actor)->only($repository->inbox_id));
    }

    /**
     * Whether the actor may put the repository back on the list.
     */
    public function update(Actor $actor, ChatRepository $repository): bool
    {
        return $repository->actor_id === $actor->actorId()
            || $repository->removed_by_actor_id->select($actor->actorId())->isDefined();
    }

    /**
     * Whether the actor may take the repository off the list.
     */
    public function delete(Actor $actor, ChatRepository $repository): bool
    {
        return $repository->actor_id === $actor->actorId()
            || $this->inboxes->exists(InboxFilters::changeableBy($actor)->only($repository->inbox_id));
    }
}
