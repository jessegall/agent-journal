<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Shell\Dto\ProcessMemory;
use App\Engine\Shell\Enums\MemorySource;
use App\Http\Data\ProcessMemoryData;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * How the memory of a process is written, and where its number comes from.
 */
#[TestSubject(ProcessMemoryData::class)]
final class ProcessMemoryDataTest extends EngineTestCase
{
    #[TestWith([1229, MemorySource::Measured, '1.2 GB', 'Most at one moment'])]
    #[TestWith([332, MemorySource::Measured, '332 MB', 'Most at one moment'])]
    #[TestWith([1229, MemorySource::MeasuredInPart, '1.2 GB+', 'Without what Docker builds'])]
    #[TestWith([1024, MemorySource::Estimate, 'Needs 1.0 GB', 'Estimate'])]
    #[TestWith([640, MemorySource::Agent, 'Needs 640 MB', 'Given by the agent'])]
    public function test_it_is_written_as_drawn(int $megabytes, MemorySource $from, string $words, string $source): void
    {
        $memory = ProcessMemoryData::ofMemory(new ProcessMemory($megabytes * 1024 ** 2, $from));

        $this->assertEquals(new ProcessMemoryData($words, $source), $memory);
    }

    #[TestWith([1, 'Last run'])]
    #[TestWith([3, 'Last 3 runs'])]
    #[TestWith([5, 'Last 5 runs'])]
    public function test_earlier_runs_are_counted(int $runCount, string $source): void
    {
        $memory = new ProcessMemory(1843 * 1024 ** 2, MemorySource::EarlierRuns, $runCount);

        $this->assertEquals(new ProcessMemoryData('Needs 1.8 GB', $source), ProcessMemoryData::ofMemory($memory));
    }
}
