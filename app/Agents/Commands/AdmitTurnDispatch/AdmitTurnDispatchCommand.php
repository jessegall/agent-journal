<?php

declare(strict_types=1);

namespace App\Agents\Commands\AdmitTurnDispatch;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The dispatcher's child admits the turn it holds the claim for, and answers whether its container is to be started
 * now: a busy session makes the turn wait, a closed one or a turn already under way settles the dispatch.
 *
 * @extends Command<bool>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class AdmitTurnDispatchCommand extends Command
{
    public function __construct(public string $id, public string $claim) {}
}
