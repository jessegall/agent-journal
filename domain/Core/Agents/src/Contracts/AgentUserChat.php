<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The chat an agent has with its user: its newest active inbox with a user in it, past the inboxes of its child agents.
 */
#[Scoped]
#[Bind(Support\AgentUserChat::class)]
interface AgentUserChat
{
    /**
     * The id of the agent's chat with its user; none for an agent that only writes with agents.
     *
     * @param  Actor  $agent
     * @return Option<string>
     */
    public function of(Actor $agent): Option;
}
