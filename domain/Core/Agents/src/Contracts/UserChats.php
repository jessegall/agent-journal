<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the chat in which a user sees what an agent shows or asks, also for an agent that works where only agents
 * write.
 */
#[Scoped]
#[Bind(Support\UserChats::class)]
interface UserChats
{
    /**
     * The inbox itself when a user is in it, or else the chat of a user the agent's work began in, however many agents
     * stand in between; none for work that began with no user.
     *
     * @param  string  $actorId  the agent
     * @param  Option<string>  $inboxId  the inbox the agent works in
     * @return Option<string>
     */
    public function shownFor(string $actorId, Option $inboxId): Option;

    /**
     * The actor id of the member of the chat who is a user, not an agent; none in a chat of agents alone or one that is
     * gone.
     *
     * @param  string  $inboxId
     * @param  Option<list<string>>  $members
     * @return Option<string>
     */
    public function userIn(string $inboxId, Option $members = new None()): Option;
}
