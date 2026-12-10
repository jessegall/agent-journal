<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Processes\Commands\StartProcess\StartProcessCommand;
use App\Deprecated\Processes\Enums\RunOrigin;
use App\Deprecated\Processes\Events\ProcessRunConsumed;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\States\StackTransaction;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * A watched run's supervisor start is held and recorded, its run is found by its output number, supervising a run another
 * supervisor already claimed leaves it alone, reaching no Docker, and a stop asked at a moment of the run comes then.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalWatchedRunsTest extends TestCase
{
    use RefreshHookDatabase;

    private int $number;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.processes.runner' => true]);
        $this->journal->owner()->agent('Builder')->holdSupervisorStarts();
        $this->journal->sessionOf('Builder')->runIn('container-1');
        $this->number = $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'cat composer.json', name: 'read the composer file', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()),
        )->get()->output;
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

    public function test_a_run_requested_to_stop_at_a_moment_is_requested_when_that_moment_comes(): void
    {
        $this->journal->stopOutputAt($this->number, ProcessRunConsumed::class, 'owner-stop');

        $run = $this->journal->runOfOutput($this->number);
        // A run's facts reach their listeners when the work that raised them commits.
        $this->app->make(StackTransaction::class)->run(
            fn () => $run->consumeFor('a-supervisor', (string) config('app.key')),
        );

        $this->assertTrue($this->journal->runOfOutput($this->number)->isStopRequested());
    }
}
