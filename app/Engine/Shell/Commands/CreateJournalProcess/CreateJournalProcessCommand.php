<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateJournalProcess;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Shell\Data\CreateJournalProcessData;
use App\Engine\Shell\Enums\LineTurn;

/**
 * Puts work of the journal itself in the line of processes; work that has a process already stays as it is.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class CreateJournalProcessCommand extends Command
{
    public function __construct(
        public CreateJournalProcessData $data,
        public LineTurn $turn = LineTurn::Agents,
    ) {}
}
