<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartLocalSubagent;

use App\Engine\Bus\Attributes\Atomic;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\SubagentStartOptions;
use Domain\Terminals\Commands\TerminalCommand;

/**
 * Creates a subagent of an agent that works in a terminal, and has that terminal start it on its headless driver.
 *
 * @extends TerminalCommand<StartedConversationData>
 */
#[Atomic]
final readonly class StartLocalSubagentCommand extends TerminalCommand
{
    public function __construct(public string $parentActorId, public SubagentStartOptions $options) {}
}
