<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartAgentChat;

use App\Agents\Dtos\AgentStart;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RepeatableRead;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;

/**
 * The owner starts an agent and opens a chat with it in one action; returns the chat's inbox id.
 *
 * @extends Command<string>
 */
#[RepeatableRead]
#[RetainedActorRequestKey]
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class StartAgentChatCommand extends Command
{
    public function __construct(public AgentStart $start) {}
}
