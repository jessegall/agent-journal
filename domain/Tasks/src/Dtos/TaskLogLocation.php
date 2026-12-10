<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use App\Search\Data\RecordLocation;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * Where a log line sits in its task: the line's own id, which never changes, and the run and line the user reads.
 *
 * @deprecated
 */
final class TaskLogLocation extends Dto
{
    public function __construct(
        #[Ulid]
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
