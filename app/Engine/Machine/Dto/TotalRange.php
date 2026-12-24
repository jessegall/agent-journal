<?php

declare(strict_types=1);

namespace App\Engine\Machine\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * What can be chosen for Docker, from the least to the most, and past which point little is left for other programs.
 */
final class TotalRange extends JournalDto
{
    /**
     * @param  int  $leastBytes
     * @param  int  $mostBytes
     * @param  Option<int>  $comfortableBytes  none on a server, which has no other programs
     */
    public function __construct(
        public readonly int $leastBytes,
        public readonly int $mostBytes,
        public readonly Option $comfortableBytes,
    ) {}
}
