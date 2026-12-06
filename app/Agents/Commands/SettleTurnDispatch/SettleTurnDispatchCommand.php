<?php

declare(strict_types=1);

namespace App\Agents\Commands\SettleTurnDispatch;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * After its start the dispatcher's child settles the dispatch: done once the turn left its reservation, else taken
 * again shortly, such as after a start that failed before its container ran.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class SettleTurnDispatchCommand extends Command
{
    public function __construct(public string $id, public string $claim) {}
}
