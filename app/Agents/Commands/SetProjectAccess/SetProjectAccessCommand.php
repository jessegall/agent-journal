<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetProjectAccess;

use App\Agents\Enums\AccessType;
use App\Agents\Values\AgentProjectReceipt;
use App\Agents\Values\ProjectAccessEdit;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\AgentCleanupPolicy;
use App\Support\Command;

/**
 * The owner sets an agent's access to one project: off, read only or writable, in the workspace it names. The
 * revision is the agent's project revision the owner saw when choosing.
 *
 * @extends Command<AgentProjectReceipt>
 */
#[RetainedActorRequestKey(answerDays: 30)]
#[Authorize(AgentCleanupPolicy::class, AccessType::Edit)]
final readonly class SetProjectAccessCommand extends Command
{
    public function __construct(
        public string $agentId,
        public ProjectAccessEdit $edit,
        public int $seenRevision,
    ) {}
}
