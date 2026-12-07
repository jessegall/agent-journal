<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Enums\CaptureStatus;
use App\Processes\Models\OutputChunk;
use App\Processes\Models\SegmentRun;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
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
        $status = CaptureStatus::Complete;

        foreach ($segment->chunks()->lazyById(500) as $chunk) {
            $stream = $chunk->stream->value;
            $status = $this->checkChunk($chunk, Option::fromArraysValue($next, $stream)->getOrElse(0), $status);
            $next[$stream] = $chunk->offset + $chunk->length;
        }

        return $this->checkLengths($segment, $next, $status);
    }

    private function checkChunk(OutputChunk $chunk, int $next, CaptureStatus $status): CaptureStatus
    {
        $stored = FilePath::in(RootFolder::ProcessOutput, $chunk->storage_path);

        if ($this->hasMissingOrMisplacedChunk($chunk, $next, $stored)) {
            return self::incomplete($status);
        }

        if ($this->hasCorruptChunk($stored, $chunk)) {
            return CaptureStatus::Corrupt;
        }

        return $status;
    }

    /** @param array<string, int> $next */
    private function checkLengths(SegmentRun $segment, array $next, CaptureStatus $status): CaptureStatus
    {
        foreach ($segment->stream_offsets as $stream => $counted) {
            if ($this->hasDifferentStreamLength($next, $stream, $counted)) {
                return self::incomplete($status);
            }
        }

        return $status;
    }

    private static function incomplete(CaptureStatus $status): CaptureStatus
    {
        if ($status === CaptureStatus::Corrupt) {
            return $status;
        }

        return CaptureStatus::Incomplete;
    }

    private function hasMissingOrMisplacedChunk(
        \App\Processes\Models\OutputChunk $chunk,
        int $next,
        \App\Support\Files\Dtos\FilePath $stored,
    ): bool
    {
        return $chunk->offset !== $next || ! $this->files->exists($stored);
    }

    private function hasCorruptChunk(
        \App\Support\Files\Dtos\FilePath $stored,
        \App\Processes\Models\OutputChunk $chunk,
    ): bool
    {
        return $this->files->digest($stored) !== $chunk->checksum;
    }

    /** @param  array<array-key, mixed>  $next */
    private function hasDifferentStreamLength(array $next, string $stream, int $counted): bool
    {
        return Option::fromArraysValue($next, $stream)->getOrElse(0) !== $counted;
    }
}
