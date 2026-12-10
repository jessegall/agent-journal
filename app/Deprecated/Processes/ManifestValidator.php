<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Resources\OutputChunkResource;
use App\Deprecated\Processes\Resources\SegmentRunResource;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use PhpOption\Option;

/**
 * Checks a segment's stored output against its manifest: each stream's pieces run on from offset 0 with no gap, every
 * stored file still matches its digest, and each stream ends where the recorder counted. A gap is Incomplete, a
 * changed file Corrupt.
 *
 * @deprecated
 */
final readonly class ManifestValidator
{
    public function __construct(private FileService $files) {}

    /**
     * Whether the segment captured its whole output and every stored piece of it still holds.
     *
     * @param  iterable<OutputChunkResource>  $chunks
     */
    public function isCaptureComplete(SegmentRunResource $segment, iterable $chunks): bool
    {
        return $segment->captureState->isComplete() && $this->stateOf($segment, $chunks)->isComplete();
    }

    /**
     * @param  iterable<OutputChunkResource>  $chunks  the segment's chunks, in the order they were stored
     */
    public function stateOf(SegmentRunResource $segment, iterable $chunks): CaptureStatus
    {
        $next = [];
        $status = CaptureStatus::Complete;

        foreach ($chunks as $chunk) {
            $stream = $chunk->stream->value;
            $status = $this->validateChunk($chunk, Option::fromArraysValue($next, $stream)->getOrElse(0), $status);
            $next[$stream] = $chunk->offset + $chunk->length;
        }

        return $this->validateLengths($segment, $next, $status);
    }

    private function validateChunk(OutputChunkResource $chunk, int $next, CaptureStatus $status): CaptureStatus
    {
        $stored = FilePath::in(RootFolder::ProcessOutput, $chunk->storagePath);

        if ($this->hasMissingOrMisplacedChunk($chunk, $next, $stored)) {
            return self::incomplete($status);
        }

        if ($this->hasCorruptChunk($stored, $chunk)) {
            return CaptureStatus::Corrupt;
        }

        return $status;
    }

    /**
     * @param  array<string, int>  $next
     */
    private function validateLengths(SegmentRunResource $segment, array $next, CaptureStatus $status): CaptureStatus
    {
        foreach ($segment->streamOffsets as $stream => $counted) {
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
        OutputChunkResource $chunk,
        int $next,
        FilePath $stored,
    ): bool {
        return $chunk->offset !== $next || ! $this->files->exists($stored);
    }

    private function hasCorruptChunk(
        FilePath $stored,
        OutputChunkResource $chunk,
    ): bool {
        return $this->files->digest($stored) !== $chunk->digest;
    }

    /**
     * @param  array<array-key, mixed>  $next
     */
    private function hasDifferentStreamLength(array $next, string $stream, int $counted): bool
    {
        return Option::fromArraysValue($next, $stream)->getOrElse(0) !== $counted;
    }
}
