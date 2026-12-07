<?php

declare(strict_types=1);

namespace App\Agents\Commands\AcceptTurnPrompt;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * The driver's prompt hook handed in a prompt during the session's turn: when it is exactly the turn's own, the work
 * the turn carries counts as delivered.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(AcceptTurnPromptHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class AcceptTurnPromptCommand extends AgentCommand
{
    public function __construct(public string $sessionId, public string $turnId, public string $prompt) {}
}
