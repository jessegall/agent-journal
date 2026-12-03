<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailAgentRestart;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;

/**
 * The restart cannot be applied, for the reason given.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class FailAgentRestartCommand extends Command
{
    public function __construct(public string $restartId, public string $reason) {}
}
