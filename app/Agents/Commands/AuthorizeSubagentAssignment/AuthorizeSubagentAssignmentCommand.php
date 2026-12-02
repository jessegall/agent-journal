<?php

declare(strict_types=1);

namespace App\Agents\Commands\AuthorizeSubagentAssignment;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Support\Command;

/**
 * The owner lets the root agent delegate work under one of the owner's own messages in a conversation with it; the
 * assignment's id.
 *
 * @extends Command<string>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class AuthorizeSubagentAssignmentCommand extends Command
{
    public function __construct(public string $agentId, public string $messageId) {}
}
