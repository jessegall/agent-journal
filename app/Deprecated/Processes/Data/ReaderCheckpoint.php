<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Dtos\ReadProgress;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Records\Enums\RecordRole;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Processes\Data\OutputRecord;
use App\Deprecated\Processes\Data\OutputProblem;

/**
 * Where a reader stands in a segment's output: per stream the next offset it expects and the unfinished line it holds,
 * and the provisional records and problems so far. A reader resumes from it after every committed chunk.
 *
 * @phpstan-type CheckpointFields array{
 *   offsets: array<string, int>,
 *   pending: array<string, string>,
 *   records: list<array{stream: string, start: int, end: int, role: string, captures: array<string, string>}>,
 *   problems: list<array{
 *     code: string,
 *     stream: string|null,
 *     start: int,
 *     end: int,
 *     reader: string,
 *     explanation: string,
 *   }>,
 * }
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ReaderCheckpoint extends Data
{
    /**
     * @param  array<string, int>  $offsets  stream => next offset
     * @param  array<string, string>  $pending  stream => bytes of the unfinished line
     * @param  list<OutputRecord>  $records
     * @param  list<OutputProblem>  $problems
     */
    public function __construct(
        public readonly array $offsets = [],
        public readonly array $pending = [],
        #[DataCollectionOf(OutputRecord::class)]
        public readonly array $records = [],
        #[DataCollectionOf(OutputProblem::class)]
        public readonly array $problems = [],
    ) {}

    public function offsetOf(OutputStream $stream): int
    {
        return Option::fromArraysValue($this->offsets, $stream->value)->getOrElse(0);
    }

    public function pendingOf(OutputStream $stream): string
    {
        return Option::fromArraysValue($this->pending, $stream->value)->getOrElse('');
    }

    /**
     * The records of one role, in the order they were read.
     *
     * @return list<OutputRecord>
     */
    public function recordsOf(RecordRole $role): array
    {
        $matching = array_filter($this->records, fn (OutputRecord $record) => $record->role === $role);

        return array_values($matching);
    }

    /**
     * How far the read got, from its newest progress record: kept with the offsets in this one value, so a resumed
     * reader and a reply both read the progress the offsets stand for.
     */
    public function progress(): ReadProgress
    {
        $records = $this->recordsOf(RecordRole::Progress);

        if (! $this->hasCheckpointRecords($records)) {
            return ReadProgress::none();
        }

        $last = $records[array_key_last($records)];

        return new ReadProgress($last->count('completed') ?? count($records), $last->count('total'));
    }

    /**
     * @param  array<array-key, mixed>  $records
     *
     * @phpstan-assert-if-true !array{} $records
     */
    private function hasCheckpointRecords(array $records): bool
    {
        return $records !== [];
    }
}
