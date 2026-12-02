<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Processes\Commands\StartProcess\StartProcessCommand;
use App\Processes\Enums\RunOrigin;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;

/**
 * A watched run's supervisor start is held and recorded, its run is found by its output number, and supervising a run another
 * supervisor already claimed leaves it alone, reaching no Docker.
 */
#[TestsMachinery(TestJournal::class)]
final class JournalWatchedRunsTest extends TestCase
{
    use RefreshHookDatabase;

    private int $number;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.processes.runner' => true]);
        $this->journal->owner()->agent('Builder')->holdSupervisorStarts();
        $this->journal->sessionOf('Builder')->runIn('container-1');
        $this->number = $this->journal->runAs('Builder', new StartProcessCommand('cat composer.json'));
    }

    public function test_a_held_supervisor_start_is_recorded_and_its_run_found_by_its_number(): void
    {
        $run = $this->journal->assertSupervisorStarted($this->number)->runOfOutput($this->number);

        $this->assertSame(RunOrigin::Watched, $run->origin);
    }

    public function test_supervising_a_run_another_supervisor_claimed_leaves_it(): void
    {
        $this->journal->runOfOutput($this->number)->consumeFor('another-supervisor', (string) config('app.key'));

        $this->journal->superviseOutput($this->number);

        $this->assertNull($this->journal->runOfOutput($this->number)->exec_id);
    }
}
