<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordHeartbeat;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\CommandEffectAttribute;
use App\States\Engine\Enums\CommandEffectType;

/**
 * Records a heartbeat of a running session at the database server's time; an ended, revoked or retired one is refused.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Update)]
#[CommandEffectAttribute(CommandEffectType::Recovery)]
final readonly class RecordHeartbeatCommand extends AgentCommand
{
    public function __construct(public string $sessionId) {}
}
