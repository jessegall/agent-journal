<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\Events\SetupRunMoved;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Override;

#[CommandTest(RecordSetupProgressCommand::class)]
final class RecordSetupProgressTest extends EngineTestCase
{
    /**
     * The setup.
     */
    private const string SETUP = 'welcome';

    private Actor $runner;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->runner = $this->actor();
    }

    public function test_the_first_step_reached_creates_the_run_in_progress(): void
    {
        $this->recordEvents();

        $run = $this->change(SetupRunChange::Step, 2);

        $this->assertSame(SetupRunStatus::InProgress, $run->status);
        $this->assertSame(2, $run->stage);
        $this->assertRaised(SetupRunMoved::class, fn (SetupRunMoved $event): bool => $event->setupRunId === $run->id);
    }

    public function test_a_step_reached_after_a_skip_takes_the_run_up_again(): void
    {
        $this->change(SetupRunChange::Step, 1);
        $this->change(SetupRunChange::Skip, 1);

        $run = $this->change(SetupRunChange::Step, 3);

        $this->assertSame(SetupRunStatus::InProgress, $run->status);
        $this->assertSame(3, $run->stage);
    }

    public function test_a_completed_run_stays_completed_when_a_step_is_opened_again(): void
    {
        $this->change(SetupRunChange::Step, 4);
        $this->change(SetupRunChange::Complete, 1);

        $run = $this->change(SetupRunChange::Step, 2);

        $this->assertSame(SetupRunStatus::Completed, $run->status);
        $this->assertTrue($run->lastCompletedAt()->isDefined());
    }

    public function test_a_restart_begins_at_the_first_stage_and_keeps_when_it_was_last_completed(): void
    {
        $this->change(SetupRunChange::Step, 4);
        $this->change(SetupRunChange::Complete, 1);

        $run = $this->change(SetupRunChange::Restart, 1);

        $this->assertSame(SetupRunStatus::Restarted, $run->status);
        $this->assertSame(1, $run->stage);
        $this->assertTrue($run->lastCompletedAt()->isDefined());
    }

    /**
     * Sends the change for the actor running the setup and reads the run back.
     */
    private function change(SetupRunChange $change, int $stage): SetupRun
    {
        $data = RecordSetupProgressData::from([
            'change' => $change,
            'stage' => $stage,
        ]);

        $run = $this->dispatch(new RecordSetupProgressCommand(self::SETUP, $data));

        return SetupRun::query()->findOrFail($run->id);
    }
}
