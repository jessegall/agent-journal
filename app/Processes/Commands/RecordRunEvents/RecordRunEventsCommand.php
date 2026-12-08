<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunEvents;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Processes\Data\RunEventBatch;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;

/**
 * Applies a batch of a run's spooled events in order, each sequence number once, then assesses the segments that ended
 * and settles the run's segments when an event ended it; it answers how many events it took.
 *
 * @extends ProcessCommand<int>
 */
#[HandledBy(RecordRunEventsHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Edit)]
#[CommandEntryAttribute(CommandEntry::Application, 'watched process supervisor')]
final readonly class RecordRunEventsCommand extends ProcessCommand
{
    /**
     * @param  string  $events  the batch as the call sent it, already validated, as JSON
     */
    public function __construct(public string $processRunId, public RunEventBatch $batch) {}
}
