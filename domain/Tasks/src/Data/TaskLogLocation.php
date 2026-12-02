<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Search\Data\RecordLocation;
use Spatie\LaravelData\Dto;

/**
 * Where a log line sits in its task: the line's own id, which never changes, and the run and line the user reads.
 */
final class TaskLogLocation extends Dto
{
    public function __construct(
        public readonly string $entryId,
        public readonly int $runNumber,
        public readonly int $sequence,
    ) {}

    public static function of(TaskLogLine $line): self
    {
        return new self($line->id, $line->runNumber, $line->sequence);
    }

    public function label(): string
    {
        return "Run {$this->runNumber}, line {$this->sequence}";
    }

    public function location(): RecordLocation
    {
        return new RecordLocation($this->entryId, $this->label());
    }
}
