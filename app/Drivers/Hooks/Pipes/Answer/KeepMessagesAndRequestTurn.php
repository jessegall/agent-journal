<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Actors\Contracts\ActorAttention;
use App\Agents\Models\PendingAgentMessage;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\WalkedCall;

/**
 * Keeps the messages of an answer that leaves its agent idle for the agent's next turn, and asks the agent for a turn for them.
 */
final readonly class KeepMessagesAndRequestTurn implements Pipe
{
    public function __construct(private ActorAttention $attention) {}

    public function handle(WalkedCall $walked): WalkedCall
    {
        $agent = $walked->agent();
        $origin = $walked->messagesOrigin();

        PendingAgentMessage::createMany($agent, $origin, $walked->answer->messages);

        $this->attention->request($agent, $origin);

        return $walked;
    }
}
