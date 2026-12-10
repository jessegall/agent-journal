<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Sessions\Data\ExecutionPolicy;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * A scratch start is an agent with no project started in a container: the runs it is admitted work in its scratch
 * folder, in no project.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalScratchStartTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_scratch_start_runs_its_lines_in_its_scratch_folder_in_no_project(): void
    {
        $run = $this->journal->scratchStart('Scratch')->createProcessRun('Look', 'pwd');

        $this->assertSame([null, ExecutionPolicy::SCRATCH_FOLDER], [$run->project_id, $run->working_folder]);
    }
}
