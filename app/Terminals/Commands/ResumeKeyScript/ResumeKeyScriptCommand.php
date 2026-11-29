<?php

declare(strict_types=1);

namespace App\Terminals\Commands\ResumeKeyScript;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentCleanupPolicy;
use App\Support\Command;

/**
 * A user lets a key script stopped part way go on from its recorded step; the request's new row version is
 * the answer.
 *
 * @extends Command<int>
 */
#[Authorize(AgentCleanupPolicy::class, AccessType::Execute)]
final readonly class ResumeKeyScriptCommand extends Command
{
    public function __construct(
        public string $requestId,
        public int $expectedRowVersion,
        public string $reason,
    ) {}
}
