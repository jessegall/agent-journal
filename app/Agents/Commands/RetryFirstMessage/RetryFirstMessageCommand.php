<?php

declare(strict_types=1);

namespace App\Agents\Commands\RetryFirstMessage;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentPolicy;
use App\Support\Command;

/**
 * Has a new conversation's failed first message sent again, once, to the same conversation as the same message, once
 * this commits.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class RetryFirstMessageCommand extends Command
{
    public function __construct(public string $agentId) {}
}
