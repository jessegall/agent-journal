<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;

/**
 * What the waits of the line read of one command.
 */
final class LinePlace extends JournalDto
{
    /**
     * @param  string  $processId
     * @param  int  $number
     * @param  bool  $isShort
     * @param  ProcessStatus  $status
     * @param  Option<string>  $executionHost  the connected machine it runs on; none for the journal's own line
     * @param  bool  $isPlaced  whether it waits for the machine of a place, where no shortage of this one holds it
     */
    public function __construct(
        public readonly string $processId,
        public readonly int $number,
        public readonly bool $isShort,
        public readonly ProcessStatus $status,
        public readonly Option $executionHost,
        public readonly bool $isPlaced,
    ) {}

    /**
     * The place of the process.
     */
    public static function of(Process $process): self
    {
        return new self(
            $process->id,
            $process->number->getOrElse(0),
            $process->is_short,
            $process->status,
            $process->execution_host,
            $process->isPlaced(),
        );
    }
}
