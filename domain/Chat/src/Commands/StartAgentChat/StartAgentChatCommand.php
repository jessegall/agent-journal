<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartAgentChat;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;
use Domain\Chat\Dtos\StartAgentChatInput;

/**
 * The owner starts an agent and opens a chat with it in one action; returns the chat's inbox id. Starting the agent
 * reads its account and profile, and opening its chat reads existing memberships.
 *
 * @extends ChatCommand<RecordIdentity>
 */
#[HandledBy(StartAgentChatHandler::class)]
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class StartAgentChatCommand extends ChatCommand
{
    public function __construct(public StartAgentChatInput $start) {}
}
