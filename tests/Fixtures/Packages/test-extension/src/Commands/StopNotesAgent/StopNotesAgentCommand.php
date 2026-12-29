<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\StopNotesAgent;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use Domain\TestExtension\Data\StopNotesAgentData;

/**
 * Stops the agent that reads the notes.
 *
 * @extends Command<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
final readonly class StopNotesAgentCommand extends Command
{
    public function __construct(public StopNotesAgentData $data) {}
}
