<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Jobs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\CatchUp;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Jobs\StartDueAutomations;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Support\CatchUpPacer;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\PicksOccurrences;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(StartDueAutomations::class)]
#[TestSubject(StartDueAutomations::class)]
final class StartDueAutomationsTest extends EngineTestCase
{
    use MakesAutomations;
    use PicksOccurrences;

    public function test_an_automation_runs_once_as_its_time_comes(): void
    {
        $maker = $this->actor();
        $automation = $this->automationAt('2027-02-01T10:30');

        $this->travelTo('2027-02-01T10:29:59+01:00');
        $this->tick();
        $this->assertDatabaseCount('automation_runs', 0);

        $this->travelTo('2027-02-01T10:30:00+01:00');

        $this->tick();
        $this->tick();

        $run = AutomationRun::query()->sole();

        $this->assertSame(RunStatus::Succeeded, $run->status);
        $this->assertSame(AutomationStatus::Done, $this->stored($automation->id)->status);
        $this->assertDatabaseCount('fixture_bookmarks', 1);

        $this->assertDatabaseHas('fixture_bookmarks', [
            'actor_id' => $maker->actorId(),
            'note' => 'What is missing?',
        ]);
    }

    public function test_a_time_that_came_while_the_journal_was_off_runs_once_when_it_is_back(): void
    {
        $this->actor();
        $this->automationAt('2027-02-01T10:30');

        $this->travel(3)->days();

        $this->tick();
        $this->tick();

        $run = AutomationRun::query()->sole();

        $this->assertTrue($run->scheduled_at->equalTo('2027-02-01T09:30:00Z'));
        $this->assertDatabaseCount('fixture_bookmarks', 1);
    }

    public function test_one_that_cannot_run_holds_up_none_of_the_others(): void
    {
        $this->actor();

        $broken = $this->automationAt('2027-02-01T10:00', 'refuse');
        $working = $this->automationAt('2027-02-01T10:30');

        $this->travel(2)->hours();
        $this->tick();

        $this->assertSame(AutomationStatus::NeedsYou, $this->stored($broken->id)->status);
        $this->assertSame(AutomationStatus::Done, $this->stored($working->id)->status);
        $this->assertDatabaseCount('fixture_bookmarks', 1);
    }

    public function test_the_work_of_a_run_that_got_lost_is_queued_again(): void
    {
        Queue::fake([PerformAutomationRun::class]);

        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $run = $this->admit($automation->id, self::occurrenceOf($automation))->get();

        $this->travel(5)->minutes();

        $this->tick();

        Queue::assertNothingPushed();

        $this->travel(6)->minutes();

        $this->tick();

        Queue::assertPushed(
            PerformAutomationRun::class,
            static fn (PerformAutomationRun $job): bool => $job->runId === $run->id,
        );
    }

    public function test_a_repeat_runs_each_time_and_is_done_after_the_last_one(): void
    {
        $this->actor();

        $automation = $this->everyTwoHours(CatchUp::OnlyLast);

        foreach (['14:00', '16:00', '18:00', '20:00', '22:00'] as $time) {
            $this->assertSame(AutomationStatus::On, $this->stored($automation->id)->status);

            $this->tickAt($time);
        }

        $this->assertSame(['14:00', '16:00', '18:00', '20:00', '22:00'], $this->timesThatRan()->all());
        $this->assertSame(AutomationStatus::Done, $this->stored($automation->id)->status);
        $this->assertDatabaseCount('fixture_bookmarks', 5);
    }

    public function test_only_the_last_of_the_missed_times_runs_and_the_rest_is_skipped(): void
    {
        $this->actor();
        $this->everyTwoHours(CatchUp::OnlyLast);

        $this->tickAt('21:00');
        $this->tickAt('21:01');

        $skipped = AutomationRun::query()->where('status', RunStatus::Skipped)->sole();

        $this->assertSame(['20:00'], $this->timesThatRan()->all());
        $this->assertSame(3, $skipped->times);
        $this->assertTrue($skipped->scheduled_at->equalTo('2027-02-01T14:00:00+01:00'));

        $this->tickAt('22:00');

        $this->assertSame(['20:00', '22:00'], $this->timesThatRan()->all());
    }

    public function test_every_missed_time_runs_one_a_minute_in_its_order(): void
    {
        $this->actor();
        $this->everyTwoHours(CatchUp::EveryOne);

        $this->tickAt('21:00');
        $this->tickAt('21:00:59');

        $this->assertSame(['14:00'], $this->timesThatRan()->all());

        $this->tickAt('21:01');
        $this->tickAt('21:02');
        $this->tickAt('21:03');
        $this->tickAt('21:04');

        $this->assertSame(['14:00', '16:00', '18:00', '20:00'], $this->timesThatRan()->all());

        $this->tickAt('22:00');

        $this->assertSame(['14:00', '16:00', '18:00', '20:00', '22:00'], $this->timesThatRan()->all());
        $this->assertDatabaseCount('automation_runs', 5);
    }

    public function test_the_settings_say_how_fast_and_how_many_missed_times_still_run(): void
    {
        $this->actor();

        $this->dispatch(new UpdateSettingCommand(CatchUpPacer::MISSED_TIME_LIMIT, 2));
        $this->dispatch(new UpdateSettingCommand(CatchUpPacer::MINUTES_BETWEEN, 10));

        $this->everyTwoHours(CatchUp::EveryOne);

        $this->tickAt('21:00');
        $this->tickAt('21:09');

        $this->assertSame(['18:00'], $this->timesThatRan()->all());

        $this->tickAt('21:10');
        $this->assertSame(['18:00', '20:00'], $this->timesThatRan()->all());

        $skipped = AutomationRun::query()->where('status', RunStatus::Skipped)->sole();
        $last = self::moment($skipped->scheduled_until->get());

        $this->assertSame(2, $skipped->times);
        $this->assertTrue($last->equalTo('2027-02-01T16:00:00+01:00'));
    }

    public function test_a_missed_time_waits_for_the_run_before_it(): void
    {
        Queue::fake([PerformAutomationRun::class]);

        $this->actor();
        $this->everyTwoHours(CatchUp::EveryOne);

        $this->tickAt('21:00');
        $this->tickAt('21:01');

        $this->assertDatabaseCount('automation_runs', 1);
    }

    public function test_a_failed_time_holds_the_next_ones_until_someone_looked(): void
    {
        $this->actor();

        $automation = $this->everyTwoHours(CatchUp::EveryOne, 'refuse');

        $this->tickAt('14:00');
        $this->tickAt('16:00');

        $this->assertSame(AutomationStatus::NeedsYou, $this->stored($automation->id)->status);
        $this->assertSame(RunStatus::Failed, AutomationRun::query()->sole()->status);
    }

    public function test_a_time_its_limit_does_not_allow_yet_waits_until_it_does(): void
    {
        $this->actor();

        $automation = $this->everyTwoHours(CatchUp::OnlyLast, limit: Limit::Daily);

        $this->tickAt('14:00:40');
        $this->tickAt('16:00');

        $waiting = $this->stored($automation->id);

        $this->assertSame(['14:00'], $this->timesThatRan()->all());
        $this->assertTrue(self::moment($waiting->next_at->get())->equalTo('2027-02-02T14:00:40+01:00'));
    }

    public function test_a_daily_limit_waits_for_twenty_four_elapsed_hours_when_the_clock_changes(): void
    {
        $this->actor();

        $repeat = RepeatData::from(['type' => RepeatType::EveryDay]);

        $this->travelTo('2027-03-27T08:00:00+01:00');
        $this->automationAt('2027-03-27T09:00', repeat: $repeat, limit: Limit::Daily);

        $this->travelTo('2027-03-27T09:00:50+01:00');
        $this->tick();

        $this->travelTo('2027-03-28T10:00:49+02:00');
        $this->tick();
        $this->assertSame(['09:00'], $this->timesThatRan()->all());

        $this->travelTo('2027-03-28T10:00:50+02:00');
        $this->tick();

        $this->assertSame(['09:00', '09:00'], $this->timesThatRan()->all());
    }

    public function test_an_automation_that_runs_one_time_is_done_after_its_first(): void
    {
        $this->actor();

        $automation = $this->everyTwoHours(CatchUp::EveryOne, limit: Limit::Once);

        $this->tickAt('21:00');
        $this->tickAt('21:01');

        $this->assertSame(['14:00'], $this->timesThatRan()->all());
        $this->assertSame(AutomationStatus::Done, $this->stored($automation->id)->status);
    }

    public function test_one_of_every_twenty_minutes_runs_three_times_an_hour_and_once_for_the_times_it_missed(): void
    {
        $this->actor();

        $repeat = RepeatData::from([
            'type' => RepeatType::Minutes,
            'minutes' => 20,
        ]);

        $this->automationAt('2027-02-01T14:00', repeat: $repeat);

        foreach (['14:00', '14:19', '14:20', '14:40', '14:59'] as $time) {
            $this->tickAt($time);
        }

        $this->assertSame(['14:00', '14:20', '14:40'], $this->timesThatRan()->all());

        $this->tickAt('17:05');
        $this->tickAt('17:06');

        $this->assertSame(['14:00', '14:20', '14:40', '17:00'], $this->timesThatRan()->all());
    }

    /**
     * An automation that runs five times on the first of February, from two in the afternoon to ten.
     */
    private function everyTwoHours(
        CatchUp $missedTimes,
        string $text = 'What is missing?',
        Limit $limit = Limit::None,
    ): AutomationResource {
        $repeat = RepeatData::from([
            'type' => RepeatType::Hours,
            'hours' => 2,
            'missedTimes' => $missedTimes,
            'until' => '2027-02-01',
        ]);

        return $this->automationAt('2027-02-01T14:00', $text, $repeat, $limit);
    }

    /**
     * The times that ran, as the clock of Amsterdam shows them, in the order they ran in.
     *
     * @return Collection<int, string>
     */
    private function timesThatRan(): Collection
    {
        return AutomationRun::query()
            ->where('status', RunStatus::Succeeded)
            ->oldest('id')
            ->get()
            ->map(static fn (AutomationRun $run): string => $run->scheduled_at
                ->setTimezone('Europe/Amsterdam')
                ->format('H:i'));
    }

    /**
     * One round of the clock at the time in Amsterdam.
     */
    private function tickAt(string $time): void
    {
        $this->travelTo("2027-02-01T{$time}+01:00");

        $this->tick();
    }

    /**
     * One round of the clock, which nobody acts in.
     */
    private function tick(): void
    {
        $this->app->make(CurrentActor::class)->withoutActor(
            fn () => $this->app->call([new StartDueAutomations(), 'handle']),
        );
    }
}
