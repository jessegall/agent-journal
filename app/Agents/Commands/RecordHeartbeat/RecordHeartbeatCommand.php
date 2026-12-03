<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordHeartbeat;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Effect;
use App\States\Engine\Enums\CommandEffectType;
use App\Support\Command;

/**
 * Records a heartbeat of a running session at the database server's time; an ended, revoked or retired one is refused.
 *
 * @extends Command<null>
 */
#[Effect(CommandEffectType::Recovery)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class RecordHeartbeatCommand extends Command
{
    public function __construct(public string $sessionId) {}
}
