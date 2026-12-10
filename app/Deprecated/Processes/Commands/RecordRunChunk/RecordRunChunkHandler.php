<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordRunChunk;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Concerns\AppendsOutput;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Exceptions\ChunkRefused;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\OutputRecorder;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;

/**
 * @deprecated
 */
final readonly class RecordRunChunkHandler implements CommandHandler
{
    use AppendsOutput;

    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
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
        $stream = $command->stream;

        $processRun = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve();

        $key = new SegmentKey($command->node, $command->attempt, $command->operation);
        $segment = $processRun->segmentAt($key)->get();
        $stored = $this->storedLengthOf($segment, $stream);
        $tail = $this->newBytes($command, $processRun, $stored);

        if ($this->hasBufferedOutput($tail)) {
            $this->appendOutput($segment, $stream, $tail);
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
