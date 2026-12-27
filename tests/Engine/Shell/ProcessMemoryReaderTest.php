<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Options\Option;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Dto\ProcessMemory;
use App\Engine\Shell\Enums\MemorySource;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessMemoryReader;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Resources\ProcessResource;
use Override;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\MeasuresProcesses;

/**
 * What a process needs while it waits, and the most it held once it runs or ended.
 */
#[TestSubject(ProcessMemoryReader::class)]
final class ProcessMemoryReaderTest extends AgentContainerTestCase
{
    use MeasuresProcesses;

    private const int MEGABYTE = 1024 ** 2;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->workingAgent();

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
    }

    public function test_one_that_runs_shows_the_most_it_held_until_now(): void
    {
        $process = $this->start('dotnet test');

        $this->assertTrue($this->memoryOf($process)->isEmpty());

        $this->reportMemory($process, 1200);

        $this->assertMemory(1200, MemorySource::Measured, $process);
    }

    public function test_one_that_ended_keeps_it_also_when_a_part_was_not_measured(): void
    {
        $whole = $this->start('go test ./...');

        $this->reportMemory($whole, 410);
        $this->recordEnd($whole, 0);

        $part = $this->start('docker compose build');

        $this->reportMemory($part, 1200, 'yes');
        $this->recordEnd($part, 0);

        $this->assertMemory(410, MemorySource::Measured, $whole);
        $this->assertMemory(1200, MemorySource::MeasuredInPart, $part);
    }

    public function test_one_nobody_measured_has_none(): void
    {
        $process = $this->start('composer install');

        $this->recordEnd($process, 0);

        $this->assertTrue($this->memoryOf($process)->isEmpty());
    }

    public function test_one_that_waits_says_what_it_needs_and_where_that_comes_from(): void
    {
        $this->ran('pytest', 1500);
        $this->ran('pytest', 1000);

        $this->start('the one that runs');

        $ranBefore = $this->start('pytest');
        $given = $this->start('php artisan test', 640);
        $unknown = $this->start('npm test');

        $this->assertMemory(1800, MemorySource::EarlierRuns, $ranBefore, runCount: 2);
        $this->assertMemory(640, MemorySource::Agent, $given);
        $this->assertMemory(1536, MemorySource::Estimate, $unknown);
    }

    public function test_one_that_waits_has_none_while_no_process_waits_for_memory(): void
    {
        $this->start('the one that runs');

        $waiting = $this->start('npm test');

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::WAITS_FOR_MEMORY, false));

        $this->assertTrue($this->memoryOf($waiting)->isEmpty());
    }

    private function assertMemory(
        int $megabytes,
        MemorySource $source,
        ProcessResource $process,
        int $runCount = 0,
    ): void {
        $expected = new ProcessMemory($megabytes * self::MEGABYTE, $source, $runCount);

        $this->assertEquals($expected, $this->memoryOf($process)->get());
    }

    /**
     * The memory of the process as it stands now.
     *
     * @param  ProcessResource  $process
     * @return Option<ProcessMemory>
     */
    private function memoryOf(ProcessResource $process): Option
    {
        $found = Process::query()->whereKey($process->id)->get();
        $memories = $this->app->make(ProcessMemoryReader::class)->memoriesOf($found);

        return Option::fromArraysValue($memories, $process->id);
    }
}
