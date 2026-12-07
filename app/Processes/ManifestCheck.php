<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Enums\CaptureStatus;
use App\Processes\Models\OutputChunk;
use App\Processes\Models\SegmentRun;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Checks a segment's stored output against its manifest: each stream's pieces run on from offset 0 with no gap, every
 * stored file still matches its digest, and each stream ends where the recorder counted. A gap is Incomplete, a
 * changed file Corrupt.
 */
final readonly class ManifestCheck
{
    public function __construct(private FileService $files) {}

    /**
     * Whether the segment captured its whole output and every stored piece of it still holds.
     */
    public function isCaptureComplete(SegmentRun $segment): bool
    {
        return $segment->capture_state->isComplete() && $this->stateOf($segment)->isComplete();
    }

    public function stateOf(SegmentRun $segment): CaptureStatus
    {
        $next = [];
        $state = CaptureStatus::Complete;

        OutputChunk::query()->ofSegmentRun($segment->id)->chunkById(500, function (
            Collection $chunks,
        ) use (&$next, &$state): void {
            $this->checkChunks($chunks, $next, $state);
        });

        foreach ($segment->stream_offsets as $stream => $counted) {
            if ((Option::fromArraysValue($next, $stream)->getOrElse(0)) !== $counted) {
                $state = $state === CaptureStatus::Corrupt ? $state : CaptureStatus::Incomplete;
            }
        }

        return $state;
    }

    /**
     * @param  Collection<int, OutputChunk>  $chunks
     * @param  array<string, int>  $next
     */
    private function checkChunks(Collection $chunks, array &$next, CaptureStatus &$state): void
    {
        foreach ($chunks as $chunk) {
            $stream = $chunk->stream->value;
            $stored = FilePath::in(RootFolder::ProcessOutput, $chunk->storage_path);

            if ($chunk->offset !== (Option::fromArraysValue($next, $stream)->getOrElse(0)) || ! $this->files->exists($stored)) {
                $state = $state === CaptureStatus::Corrupt ? $state : CaptureStatus::Incomplete;
            } elseif ($this->files->digest($stored) !== $chunk->checksum) {
                $state = CaptureStatus::Corrupt;
            }

            $next[$stream] = $chunk->offset + $chunk->length;
        }
    }
}
