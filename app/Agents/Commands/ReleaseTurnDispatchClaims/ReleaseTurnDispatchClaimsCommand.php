<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReleaseTurnDispatchClaims;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The dispatcher, as it starts, takes back every turn a dispatcher that was killed still held, so they are due at once
 * instead of when their claims run out.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class ReleaseTurnDispatchClaimsCommand extends Command {}
