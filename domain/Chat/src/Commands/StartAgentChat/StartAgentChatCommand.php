<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartAgentChat;

use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;
use Domain\Chat\Dtos\StartAgentChatInput;

/**
 * The owner starts an agent and opens a chat with it in one action; returns the chat's inbox id. Starting the agent
 * reads its account and profile, and opening its chat reads existing memberships.
 *
 * @extends ChatCommand<RecordIdentity>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
final readonly class StartAgentChatCommand extends ChatCommand
{
    public function __construct(public StartAgentChatInput $start) {}
}
