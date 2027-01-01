<?php

declare(strict_types=1);

namespace Domain\Demos\Data;

use App\Engine\Data\JournalData;

/**
 * The run a report is about.
 */
final class DemoRunData extends JournalData
{
    public function __construct(
        public readonly int $runNumber,
    ) {}

    /**
     * The values as their Data.
     *
     * @param  int  $runNumber
     * @return static
     */
    public static function new(int $runNumber): static
    {
        return new static($runNumber);
    }
}
