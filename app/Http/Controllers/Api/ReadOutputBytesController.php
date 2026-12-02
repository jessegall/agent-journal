<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Agents\Data\EvidenceRange;
use App\Api\Processes\OutputBytes;
use App\Api\Processes\ReadOutputBytesPayload;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\CommandRules\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use App\CommandRules\Enums\EvidenceSource;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Processes\StoredOutput;

/**
 * Answers a bounded range of a part's stream and records exactly those bytes as evidence read.
 */
final readonly class ReadOutputBytesController
{
    #[Dispatches(RecordEvidenceReadsCommand::class)]
    public function __invoke(
        ReadOutputBytesPayload $call,
        ProcessRun $processRun,
        StoredOutput $output,
        CommandBus $commands,
    ): OutputBytes {
        $part = PartRun::findLatestAttemptAt($processRun, $call->part);
        $bytes = $output->range($part, $call->stream, $call->from, $call->length);
        $endByte = $call->from + strlen($bytes);
        $range = EvidenceRange::bytes($part->id, EvidenceSource::of($call->stream), $call->from, $endByte);
        $shown = RunOutcome::resolveVersionOf($processRun->id);
        $commands->run(new RecordEvidenceReadsCommand($processRun->id, [$range], $shown));

        return new OutputBytes(
            'diagnostic output',
            $call->stream->value,
            base64_encode($bytes),
            strlen($bytes),
            $call->from,
            $endByte,
        );
    }
}
