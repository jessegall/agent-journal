<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReconcileLostRuns;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The journal marks the runs whose supervisor fell silent as lost.
 *
 * @extends Command<int>
 */
#[CommandEntryAttribute(CommandEntry::HostControl)]
final readonly class ReconcileLostRunsCommand extends Command {}
