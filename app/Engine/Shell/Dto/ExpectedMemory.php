<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;

/**
 * The memory a process counts for before it runs, and how many earlier runs say so.
 */
final class ExpectedMemory extends JournalDto
{
    /**
     * @param  int  $bytes
     * @param  int  $runCount  0 while no run of the same command says more than the estimate
     */
    public function __construct(public readonly int $bytes, public readonly int $runCount = 0) {}
}
