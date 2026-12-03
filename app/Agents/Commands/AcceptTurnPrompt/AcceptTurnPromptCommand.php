<?php

declare(strict_types=1);

namespace App\Agents\Commands\AcceptTurnPrompt;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Support\Command;

/**
 * The driver's prompt hook handed in a prompt during the session's turn: when it is exactly the turn's own, the work
 * the turn carries counts as delivered.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class AcceptTurnPromptCommand extends Command
{
    public function __construct(public string $sessionId, public string $turnId, public string $prompt) {}
}
