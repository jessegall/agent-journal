<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Commands\SendDriverRequestAgain;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentCleanupPolicy;
use App\Support\Command;

/**
 * A user sends an uncertain delivery again as a new request, having confirmed it may arrive twice; the original
 * keeps its uncertainty and the new request's id is the answer.
 *
 * @extends Command<string>
 */
#[Authorize(AgentCleanupPolicy::class, AccessType::Edit)]
final readonly class SendDriverRequestAgainCommand extends Command
{
    public function __construct(
        public string $requestId,
        public bool $confirmsPossibleDuplicate,
        public string $reason,
    ) {}
}
