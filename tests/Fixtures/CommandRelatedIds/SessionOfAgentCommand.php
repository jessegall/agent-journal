<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandRelatedIds;

use App\Bus\Command;

/**
 * A command that carries a session's id beside its agent's, which the handler could read through the session.
 *
 * @extends Command<null>
 */
final readonly class SessionOfAgentCommand extends Command
{
    public function __construct(public string $agentId, public string $sessionId) {}
}
