<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunChunk;

use App\Bus\Contracts\CommandHandler;
use App\Models\Runs\ProcessRun;
use App\Processes\Exceptions\ChunkRefused;
use App\Processes\Execution\RecordedRunEvents;
use App\Processes\Values\PartKey;
use App\Reads\Contracts\OutputRecorder;

final readonly class RecordRunChunkHandler implements CommandHandler
{
    public function __construct(private OutputRecorder $recorder) {}

    /**
     * Appends what the chunk adds past the bytes already held and answers the offset the journal now holds, never one
     * worked out from the sender's numbers.
     *
     * @throws ChunkRefused
     */
    public function handle(RecordRunChunkCommand $command): int
    {
        // The run's lock holds every chunk of it in turn, so one offset is published once.
        $processRun = ProcessRun::query()->whereKey($command->processRunId)->lockForUpdate()->firstOrFail();

        $events = new RecordedRunEvents($processRun, $this->recorder);
        $part = new PartKey($command->node, $command->attempt, $command->operation);
        $stored = $events->outputOffset($part, $command->stream);
        $bytes = base64_decode($command->bytes, true);

        if ($bytes === false) {
            throw ChunkRefused::malformed($processRun->id);
        }

        if ($command->offset > $stored) {
            throw ChunkRefused::gap($processRun->id, $command->offset, $stored);
        }

        // A chunk sent again after a lost acknowledgement overlaps what is held: only its new tail is appended.
        $tail = substr($bytes, $stored - $command->offset);

        if ($tail !== '') {
            $events->output($part, $command->stream, $tail);
        }

        return $stored + strlen($tail);
    }
}
