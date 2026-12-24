<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateJournalProcess;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Command;
use App\Engine\Shell\Data\CreateJournalProcessData;
use App\Engine\Shell\Models\Process;

/**
 * Puts work of the journal itself in the line of processes; work that has a process already stays as it is.
 *
 * @extends Command<null>
 */
#[InternalCommand]
#[SerializedBy(Process::class)]
final readonly class CreateJournalProcessCommand extends Command
{
    public function __construct(public CreateJournalProcessData $data) {}
}
