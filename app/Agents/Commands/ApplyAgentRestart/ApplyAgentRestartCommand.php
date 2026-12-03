<?php

declare(strict_types=1);

namespace App\Agents\Commands\ApplyAgentRestart;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;

/**
 * The restart's turn ended, or none ran: the session takes the new settings and an interrupted agent is woken on them.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class ApplyAgentRestartCommand extends Command
{
    public function __construct(public string $restartId) {}
}
