<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Processes\RecordShownOutputPayload;
use App\Api\Processes\ShownOutputRecorded;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\CommandRules\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;

/**
 * Records every stream a run printed as read by the caller, who was shown it whole.
 */
final readonly class RecordShownOutputController
{
    #[Dispatches(RecordEvidenceReadsCommand::class)]
    public function __invoke(
        RecordShownOutputPayload $call,
        ProcessRun $processRun,
        CommandBus $commands,
    ): ShownOutputRecorded {
        $streams = $commands->run(new RecordEvidenceReadsCommand(
            $processRun->id,
            $processRun->shownRanges(),
            RunOutcome::resolveVersionOf($processRun->id),
        ));

        return new ShownOutputRecorded($streams);
    }
}
