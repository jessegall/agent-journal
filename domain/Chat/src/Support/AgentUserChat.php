<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;

/**
 * The chat an agent has with its user: its newest active inbox with a user in it, past the inboxes of its subagents.
 */
final readonly class AgentUserChat
{
    public function __construct(private InboxesApi $inboxes, private UserReader $users) {}

    /**
     * The id of the agent's chat with its user; none for an agent that only writes with agents.
     *
     * @param  Actor  $agent
     * @return Option<string>
     */
    public function of(Actor $agent): Option
    {
        $userIds = array_map(static fn (Actor $user): string => $user->actorId(), $this->users->all());
        $filters = InboxFilters::forActor($agent)->matching(ArchiveFilter::Active)->withAnyOf($userIds)->limit(1);

        return Option::fromValue($this->inboxes->findMany($filters)->first())
            ->map(static fn (InboxContract $chat): string => $chat->id);
    }
}
