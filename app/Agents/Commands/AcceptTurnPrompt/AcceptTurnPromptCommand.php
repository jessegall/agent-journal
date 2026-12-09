<?php

declare(strict_types=1);

namespace App\Agents\Commands\AcceptTurnPrompt;

use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;

/**
 * The driver's prompt hook handed in a prompt during the session's turn: when it is exactly the turn's own, the work
 * the turn carries counts as delivered. Only the session's own turn state runs it, from that session's prompt hook.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(AcceptTurnPromptHandler::class)]
final readonly class AcceptTurnPromptCommand extends AgentCommand
{
    public function __construct(public string $sessionId, public string $turnId, public string $prompt) {}
}
