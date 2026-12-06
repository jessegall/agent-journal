<?php

declare(strict_types=1);

namespace App\Processes\Contracts;

use App\Processes\Enums\OutputStream;
use App\Processes\Models\SegmentRun;

/**
 * The output a run's segments stored, read back by stream.
 */
interface StoredOutput
{
    /**
     * The bytes of the segment's stream from the first byte on, at most that many.
     */
    public function range(SegmentRun $segment, OutputStream $stream, int $firstByte, int $length): string;

    /**
     * The last lines of a stream, how many bytes come before them and where they end.
     *
     * @return array{text: string, before: int, end: int}
     */
    public function tail(SegmentRun $segment, OutputStream $stream, int $lines): array;

    /**
     * The last lines that end before a byte of a stream, how many bytes come before them and where they end.
     *
     * @return array{text: string, before: int, end: int}
     */
    public function linesBefore(SegmentRun $segment, OutputStream $stream, int $endByte, int $lines): array;

    /**
     * The text of a stream from a byte on, cut after a whole line when more follows, whether its last line still waits
     * for its newline, and where the next read starts.
     *
     * @return array{text: string, isLastLineOpen: bool, next: int}
     */
    public function linesFrom(SegmentRun $segment, OutputStream $stream, int $startByte): array;

    /**
     * Where the last line of a stream starts while it has no newline yet, else the stream's end.
     */
    public function openLineStart(SegmentRun $segment, OutputStream $stream): int;
}
