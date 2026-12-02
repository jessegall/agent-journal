<?php

declare(strict_types=1);

namespace App\Projects\Commands\CancelProjectChange;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Projects\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner cancels an agent's change that still waits for its session to leave; a change already applied or gone
 * stays as it is.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class CancelProjectChangeCommand extends Command
{
    public function __construct(
        public string $agentId,
        public string $changeId,
    ) {}
}
