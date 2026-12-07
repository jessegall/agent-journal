<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunChunk;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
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

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::Application, 'watched process supervisor')]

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
        $tail = $this->newBytes($command, $processRun, $stored);

        if ($this->hasBufferedOutput($tail)) {
            $events->output($segment, $command->stream, $tail);
        }

        return $stored + strlen($tail);
    }

    private function newBytes(RecordRunChunkCommand $command, ProcessRun $run, int $stored): string
    {
        $bytes = base64_decode($command->bytes, true);

        $runId = $run->id;

        if ($bytes === false) {
            throw ChunkRefused::malformed($runId);
        }

        $offset = $command->offset;

        if ($this->startsAfterStoredOutput($offset, $stored)) {
            throw ChunkRefused::gap($runId, $offset, $stored);
        }

        // A retry can overlap the output already held.
        return substr($bytes, $stored - $offset);
    }

    /** @phpstan-assert-if-true !'' $tail */
    private function hasBufferedOutput(string $tail): bool
    {
        return $tail !== '';
    }

    private function startsAfterStoredOutput(int $offset, int $stored): bool
    {
        return $offset > $stored;
    }
}
