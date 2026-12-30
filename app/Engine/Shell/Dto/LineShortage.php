<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Enums\LineShortageCause;

/**
 * Why the next command does not start yet, with what it needs and what is free when memory of the containers is short.
 */
final class LineShortage extends JournalDto
{
    /**
     * @param  LineShortageCause  $cause
     * @param  int  $neededBytes  what the command and the running ones still need together
     * @param  int  $freeBytes  what the machine of the containers has free
     * @param  int  $startingBytes  how much of what is needed is for the running ones
     */
    public function __construct(
        public readonly LineShortageCause $cause,
        public readonly int $neededBytes = 0,
        public readonly int $freeBytes = 0,
        public readonly int $startingBytes = 0,
    ) {}

    /**
     * Whether what the line waits for is the processor.
     */
    public function isForProcessor(): bool
    {
        return $this->cause->is(LineShortageCause::Processor);
    }
}
