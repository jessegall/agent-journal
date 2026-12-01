<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Commands\RetryDriverRequest;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentCleanupPolicy;
use App\Support\Command;

/**
 * A user sends a failed or unavailable driver request again, as a new attempt under its own key; the
 * request's new row version is the answer.
 *
 * @extends Command<int>
 */
#[Authorize(AgentCleanupPolicy::class, AccessType::Edit)]
final readonly class RetryDriverRequestCommand extends Command
{
    public function __construct(
        public string $requestId,
        public int $expectedRowVersion,
        public string $reason,
    ) {}
}
