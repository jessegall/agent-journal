<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Support;

use App\Deprecated\Processes\Data\OutputProblem;
use App\Deprecated\Processes\Data\OutputRecord;
use App\Deprecated\Processes\Data\ReaderCheckpoint;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Enums\ProblemCode;
use PhpOption\Option;

/**
 * Gathers one read's records, problems, offsets and unfinished lines, then builds the next checkpoint once, so a long
 * output is not copied line by line.
 *
 * @deprecated
 */
final class CheckpointBuilder
{
    /**
     * @var array<string, int>
     */
    private array $offsets;

    /**
     * @var array<string, string>
     */
    private array $pending;

    /**
     * @var list<OutputRecord>
     */
    private array $records;

    /**
     * @var list<OutputProblem>
     */
    private array $problems;

    public function __construct(ReaderCheckpoint $from, private readonly string $readerRevision)
    {
        $this->offsets = $from->offsets;
        $this->pending = $from->pending;
        $this->records = $from->records;
        $this->problems = $from->problems;
    }

    public function offsetOf(OutputStream $stream): int
    {
        return Option::fromArraysValue($this->offsets, $stream->value)->getOrElse(0);
    }

    public function pendingOf(OutputStream $stream): string
    {
        return Option::fromArraysValue($this->pending, $stream->value)->getOrElse('');
    }

    public function holdUntilMore(OutputStream $stream, string $bytes, int $nextOffset): void
    {
        $this->pending[$stream->value] = $bytes;
        $this->offsets[$stream->value] = $nextOffset;
    }

    public function record(OutputRecord $record): void
    {
        $this->records[] = $record;
    }

    public function problem(ProblemCode $code, OutputStream $stream, int $start, int $end, string $explanation): void
    {
        $this->problems[] = new OutputProblem($code, $stream, $start, $end, $this->readerRevision, $explanation);
    }

    public function problemOfWholeOutput(ProblemCode $code, string $explanation): void
    {
        $this->problems[] = OutputProblem::ofWholeOutput($code, $this->readerRevision, $explanation);
    }

    /**
     * @return list<string>
     */
    public function streamsWithPending(): array
    {
        $pending = array_filter($this->pending, fn (string $bytes) => $bytes !== '');

        return array_keys($pending);
    }

    public function build(): ReaderCheckpoint
    {
        return ReaderCheckpoint::from([
            'offsets' => $this->offsets,
            'pending' => $this->pending,
            'records' => $this->records,
            'problems' => $this->problems,
        ]);
    }
}
