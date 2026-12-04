<?php

declare(strict_types=1);

namespace App\Processes\Contracts;

use App\Processes\Enums\OutputStream;
use App\Processes\Models\PartRun;

/**
 * The output a run's parts stored, read back by stream.
 */
interface StoredOutput
{
    /**
     * The last lines of a stream, how many bytes come before them and where they end.
     *
     * @return array{text: string, before: int, end: int}
     */
    public function tail(PartRun $part, OutputStream $stream, int $lines): array;

    /**
     * The last lines that end before a byte of a stream, how many bytes come before them and where they end.
     *
     * @return array{text: string, before: int, end: int}
     */
    public function linesBefore(PartRun $part, OutputStream $stream, int $endByte, int $lines): array;

    /**
     * The text of a stream from a byte on, cut after a whole line when more follows, whether its last line still waits
     * for its newline, and where the next read starts.
     *
     * @return array{text: string, isLastLineOpen: bool, next: int}
     */
    public function linesFrom(PartRun $part, OutputStream $stream, int $startByte): array;

    /**
     * Where the last line of a stream starts while it has no newline yet, else the stream's end.
     */
    public function openLineStart(PartRun $part, OutputStream $stream): int;
}
