<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\TryNotesAgentStart;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use Domain\TestExtension\Data\TryNotesAgentStartData;

/**
 * Tries the start of the agent that reads the notes again, and gives whether anything waited.
 *
 * @extends Command<bool>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
final readonly class TryNotesAgentStartCommand extends Command
{
    public function __construct(public TryNotesAgentStartData $data) {}
}
