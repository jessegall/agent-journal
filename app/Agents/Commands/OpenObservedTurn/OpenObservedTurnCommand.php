<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenObservedTurn;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Sessions\Data\TurnRequest;

/**
 * A terminal session's turn state opens the turn a prompt typed in its terminal started: only that state runs it.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Update)]
final readonly class OpenObservedTurnCommand extends AgentCommand
{
    public function __construct(public TurnRequest $request) {}
}
