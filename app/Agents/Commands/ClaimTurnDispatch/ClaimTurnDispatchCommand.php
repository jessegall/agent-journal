<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnDispatch;

use App\Agents\Data\TurnDispatchClaim;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The dispatcher takes the turn due longest under a new claim; none is due when it answers nothing.
 *
 * @extends Command<TurnDispatchClaim|null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class ClaimTurnDispatchCommand extends Command {}
