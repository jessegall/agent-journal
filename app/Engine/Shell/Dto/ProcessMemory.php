<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\Enums\MemorySource;

/**
 * The memory of a process: the most it held, or what it needs while it waits, with where the number comes from.
 */
final class ProcessMemory extends JournalDto
{
    /**
     * @param  int  $bytes
     * @param  MemorySource  $source
     * @param  int  $runCount  how many earlier runs the number comes from; 0 for any other source
     */
    public function __construct(
        public readonly int $bytes,
        public readonly MemorySource $source,
        public readonly int $runCount = 0,
    ) {}

    /**
     * The most a process held at one moment.
     */
    public static function used(UsedMemoryData $memory): self
    {
        $source = $memory->isIncomplete ? MemorySource::MeasuredInPart : MemorySource::Measured;

        return new self($memory->bytes, $source);
    }

    /**
     * What a process that waits needs, by its earlier runs, its agent or the estimate.
     */
    public static function needed(ExpectedMemory $expected, bool $isGivenByAgent): self
    {
        $source = match (true) {
            $expected->runCount > 0 => MemorySource::EarlierRuns,
            $isGivenByAgent => MemorySource::Agent,
            default => MemorySource::Estimate,
        };

        return new self($expected->bytes, $source, $expected->runCount);
    }
}
