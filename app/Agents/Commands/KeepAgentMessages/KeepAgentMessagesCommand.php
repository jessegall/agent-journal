<?php

declare(strict_types=1);

namespace App\Agents\Commands\KeepAgentMessages;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;

/**
 * Keeps the messages the states answered a hook with for the agent's next turn, when that hook leaves the agent idle,
 * and asks the agent for a turn for them. Only answering a hook runs it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(KeepAgentMessagesHandler::class)]
final readonly class KeepAgentMessagesCommand extends AgentCommand
{
    /**
     * @param  list<string>  $messages
     */
    public function __construct(
        public ActorReference $agent,
        public AttentionOrigin $origin,
        public array $messages,
    ) {}
}
