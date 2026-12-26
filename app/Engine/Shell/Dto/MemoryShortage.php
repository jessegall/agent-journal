<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;

/**
 * Why the next command does not start yet: what it needs and what is free, or that the machine of the terminal is short.
 */
final class MemoryShortage extends JournalDto
{
    /**
     * @param  int  $neededBytes  what the command and those that just started need together
     * @param  int  $freeBytes  what the machine of the containers has free
     * @param  bool  $isOfTerminal  whether the machine of the terminal is short, whatever its containers have
     * @param  int  $startingBytes  how much of what is needed is for those that just started
     */
    public function __construct(
        public readonly int $neededBytes,
        public readonly int $freeBytes,
        public readonly bool $isOfTerminal = false,
        public readonly int $startingBytes = 0,
    ) {}
}
