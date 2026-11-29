<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordFirstMessageFailure;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentPolicy;
use App\Support\Command;

/**
 * Keeps a new conversation's first message whose delivery failed, with why, so its owner can have it sent again once.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class RecordFirstMessageFailureCommand extends Command
{
    public function __construct(
        public string $agentId,
        public string $inboxId,
        public string $body,
        public string $failure,
    ) {}
}
