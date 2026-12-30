<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\Option;
use App\Engine\Shell\Dto\ProcessProgress;
use App\Engine\Shell\Progress\ProcessProgressReader;

/**
 * How many of its files a scan is through, by what the program printed about how far it is.
 */
final readonly class ScanCounter
{
    public function __construct(private ProcessProgressReader $progress) {}

    /**
     * How far the program says it is, in percent; none while it says nothing.
     *
     * @param  string  $printed
     * @return Option<int>
     */
    public function percentageIn(string $printed): Option
    {
        return $this->progress->progressIn($printed)
            ->map(static fn (ProcessProgress $progress): int => $progress->percentage);
    }

    /**
     * How many of the total the program is through; none of them while it says nothing.
     */
    public function filesIn(string $printed, int $total): int
    {
        return intdiv($total * $this->percentageIn($printed)->getOrElse(0), 100);
    }
}
