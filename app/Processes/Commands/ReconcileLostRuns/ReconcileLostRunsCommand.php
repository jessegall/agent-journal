<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReconcileLostRuns;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Processes\ProcessCommand;

/**
 * The journal marks the runs whose supervisor fell silent as lost.
 *
 * @extends ProcessCommand<int>
 */
#[HandledBy(ReconcileLostRunsHandler::class)]
#[CommandEntryAttribute(CommandEntry::HostControl, 'process reconcile')]
final readonly class ReconcileLostRunsCommand extends ProcessCommand {}
