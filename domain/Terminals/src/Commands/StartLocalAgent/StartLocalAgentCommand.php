<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartLocalAgent;

use App\Engine\Bus\Attributes\Atomic;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStartOptions;
use Domain\Terminals\Commands\TerminalCommand;

/**
 * Creates a child agent of an agent that works in a terminal, and has that terminal start it on its headless driver.
 *
 * @extends TerminalCommand<StartedConversationData>
 */
#[Atomic]
final readonly class StartLocalAgentCommand extends TerminalCommand
{
    public function __construct(public string $hostActorId, public AgentStartOptions $options) {}
}
