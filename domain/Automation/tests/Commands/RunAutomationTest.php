<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\RunAutomation\RunAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationRunStarted;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\PicksOccurrences;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RunAutomationCommand::class)]
final class RunAutomationTest extends EngineTestCase
{
    use MakesAutomations;
    use PicksOccurrences;

    public function test_two_workers_that_picked_the_same_time_start_one_run(): void
    {
        Queue::fake([PerformAutomationRun::class]);

        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $firstPick = $this->stored($automation->id)->pickedTime(50);
        $secondPick = $this->stored($automation->id)->pickedTime(50);

        $this->recordEvents();

        $run = $this->dispatch(new RunAutomationCommand($automation->id, $firstPick))->get();
        $second = $this->dispatch(new RunAutomationCommand($automation->id, $secondPick));

        $this->assertSame(RunStatus::Waiting, $run->status);
        $this->assertTrue($second->isEmpty());
        $this->assertDatabaseCount('automation_runs', 1);
        $this->assertRaisedTimes(AutomationRunStarted::class, 1);

        Queue::assertPushed(PerformAutomationRun::class, 1);

        Queue::assertPushed(
            PerformAutomationRun::class,
            static fn (PerformAutomationRun $job): bool => $job->runId === $run->id,
        );
    }

    public function test_a_worker_holds_the_automation_until_its_run_is_stored(): void
    {
        Queue::fake([PerformAutomationRun::class]);

        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        DB::enableQueryLog();

        $this->dispatch(new RunAutomationCommand($automation->id, self::occurrenceOf($automation)));

        $queries = array_column(DB::getQueryLog(), 'query');

        $lock = array_find_key($queries, static fn (string $query): bool => str_contains($query, '"automations"')
            && str_ends_with($query, 'for no key update'));

        $insert = array_find_key($queries, static fn (string $query): bool => str_starts_with(
            $query,
            'insert into "automation_runs"',
        ));

        $this->assertNotNull($lock);
        $this->assertGreaterThan($lock, $insert);
    }

    public function test_a_time_that_was_moved_after_the_pick_does_not_run(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $picked = $this->stored($automation->id)->pickedTime(50);
        $moved = UpdateAutomationData::new($automation->title, self::timeIn('2027-02-02T10:30'), self::action(), 1);

        $this->dispatch(new UpdateAutomationCommand($automation->id, $moved));

        $run = $this->dispatch(new RunAutomationCommand($automation->id, $picked));

        $this->assertTrue($run->isEmpty());
        $this->assertDatabaseCount('automation_runs', 0);

        $next = self::moment($this->stored($automation->id)->next_at->get());

        $this->assertTrue($next->equalTo('2027-02-02T09:30:00Z'));
    }

    public function test_an_automation_that_was_switched_off_after_the_pick_does_not_run(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $picked = $this->stored($automation->id)->pickedTime(50);

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(false, 1)));

        $run = $this->dispatch(new RunAutomationCommand($automation->id, $picked));

        $this->assertTrue($run->isEmpty());
        $this->assertDatabaseCount('automation_runs', 0);
    }
}
