<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartNewProviderSession;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * The owner starts a new provider session in place of the one its provider refused: the next start opens a new one
 * instead of resuming, and the work held back is offered again.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
#[HandledBy(StartNewProviderSessionHandler::class)]
final readonly class StartNewProviderSessionCommand extends AgentCommand
{
    public function __construct(public string $agentId) {}
}
