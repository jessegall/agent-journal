<?php

declare(strict_types=1);

namespace App\Agents\Commands\RunSession;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The queue worker runs an admitted turn in a container named by its request; a turn already past its reservation
 * gets none.
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class RunSessionCommand extends Command
{
    public function __construct(public string $turnId) {}
}
