<?php

declare(strict_types=1);

namespace App\Agents\Commands\KillAgentRun;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;

/**
 * The restart's turn did not end in time: its run is ended at once.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class KillAgentRunCommand extends Command
{
    public function __construct(public string $restartId) {}
}
