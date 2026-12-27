<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\LoseAgentSession;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\AgentSession;

/**
 * Forgets a session whose conversation is nowhere any more.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class LoseAgentSessionCommand extends Command
{
    public function __construct(
        #[Target(AgentSession::class)]
        public string $sessionId,
    ) {}
}
