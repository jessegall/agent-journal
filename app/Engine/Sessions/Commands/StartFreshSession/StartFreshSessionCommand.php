<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\StartFreshSession;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Data\SessionVersionData;

/**
 * Forgets an agent's saved session on one driver, so its next turn begins a new one; its conversations, files and its sessions
 * on other drivers stay.
 *
 * @extends Command<null>
 */
#[PageCommand]
final readonly class StartFreshSessionCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $agentId,
        public string $sessionId,
        public SessionVersionData $data,
    ) {}
}
