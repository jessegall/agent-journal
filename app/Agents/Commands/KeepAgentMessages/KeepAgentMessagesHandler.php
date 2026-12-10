<?php

declare(strict_types=1);

namespace App\Agents\Commands\KeepAgentMessages;

use App\Actors\Commands\RequestActorAttention\RequestActorAttentionCommand;
use App\Agents\Models\PendingAgentMessage;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Keeps each message waiting for the agent, then asks the agent for its attention.
 */
final readonly class KeepAgentMessagesHandler implements CommandHandler
{
    /**
     * @return Generator<int, RequestActorAttentionCommand, mixed, void>
     */
    public function handle(KeepAgentMessagesCommand $command): Generator
    {
        PendingAgentMessage::createMany($command->agent, $command->origin, $command->messages);

        yield new RequestActorAttentionCommand($command->agent, $command->origin);
    }
}
