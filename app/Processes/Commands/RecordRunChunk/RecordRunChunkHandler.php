<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunChunk;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Exceptions\ChunkRefused;
use App\Processes\Execution\RunEventSink;
use App\Processes\Models\ProcessRun;
use App\Processes\Support\Reads\Contracts\OutputRecorder;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

final readonly class RecordRunChunkHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private OutputRecorder $recorder,

    ) {}

    /**
     * Appends what the chunk adds past the bytes already held and answers the offset the journal now holds, never one
     * worked out from the sender's numbers.
     *
     * @throws ChunkRefused
     */
    public function handle(RecordRunChunkCommand $command): int
    {
        // The run's lock holds every chunk of it in turn, so one offset is published once.
        $processRun = $this->run->resolve();

        $events = new RunEventSink($processRun, $this->recorder);
        $segment = new SegmentKey($command->node, $command->attempt, $command->operation);
        $stored = $events->outputOffset($segment, $command->stream);
        $bytes = $this->decodeChunk($command, $processRun, $stored);

        return $this->appendChunkTail($events, $segment, $command, $stored, $bytes);
    }

    private function decodeChunk(RecordRunChunkCommand $command, ProcessRun $run, int $stored): string
    {
        $bytes = base64_decode($command->bytes, true);

        $id = $run->id;

        if ($bytes === false) {
            throw ChunkRefused::malformed($id);
        }

        $offset = $command->offset;

        if ($offset > $stored) {
            throw ChunkRefused::gap($id, $offset, $stored);
        }

        return $bytes;
    }

    private function appendChunkTail(
        RunEventSink $events,
        SegmentKey $segment,
        RecordRunChunkCommand $command,
        int $stored,
        string $bytes,
    ): int {
        // A chunk sent again after a lost acknowledgement overlaps what is held: only its new tail is appended.
        $tail = substr($bytes, $stored - $command->offset);

        if ($tail !== '') {
            $events->output($segment, $command->stream, $tail);
        }

        return $stored + strlen($tail);
    }
}
