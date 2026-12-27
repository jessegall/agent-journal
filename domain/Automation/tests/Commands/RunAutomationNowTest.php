<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationRunResource;
use Domain\Automation\Support\HistoryPruner;
use Domain\Automation\Tests\Support\MakesAutomations;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RunAutomationNowCommand::class)]
final class RunAutomationNowTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_the_work_is_done_at_once_and_the_time_it_waits_for_stays(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $run = $this->runNow($automation->id, 'first');
        $kept = $this->stored($automation->id);

        $this->assertSame(RunCause::RunNow, $run->cause);
        $this->assertSame(RunStatus::Succeeded, AutomationRun::query()->sole()->status);
        $this->assertDatabaseCount('fixture_bookmarks', 1);
        $this->assertSame(AutomationStatus::On, $kept->status);
        $this->assertTrue(self::moment($kept->next_at->get())->equalTo('2027-02-01T10:30:00+01:00'));
    }

    public function test_an_automation_that_is_off_runs_and_stays_off(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(false, 1)));
        $this->runNow($automation->id, 'first');

        $this->assertDatabaseCount('fixture_bookmarks', 1);
        $this->assertSame(AutomationStatus::Off, $this->stored($automation->id)->status);
    }

    public function test_pressed_twice_quickly_it_runs_once(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $first = $this->runNow($automation->id, 'first');
        $second = $this->runNow($automation->id, 'first');

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('automation_runs', 1);
        $this->assertDatabaseCount('fixture_bookmarks', 1);
    }

    public function test_another_request_waits_for_the_run_that_is_not_done(): void
    {
        Queue::fake([PerformAutomationRun::class]);

        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->runNow($automation->id, 'first');

        $this->assertRefused('automation.still_running', $automation->id, 'second');
    }

    public function test_a_failed_immediate_run_is_recorded_and_its_partial_work_is_rolled_back(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30', 'break');
        $run = $this->runNow($automation->id, 'first');

        $this->assertSame(RunStatus::Failed, AutomationRun::query()->findOrFail($run->id)->status);
        $this->assertDatabaseCount('fixture_bookmarks', 0);
    }

    public function test_an_hour_after_the_last_run_it_may_run_again_and_not_a_second_sooner(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-02T10:30', limit: Limit::Hourly);

        $this->travelTo('2027-02-01T10:00:00+01:00');
        $this->runNow($automation->id, 'first');

        $this->travelTo('2027-02-01T10:59:59+01:00');
        $this->assertRefused('automation.limit_reached', $automation->id, 'second');

        $this->travelTo('2027-02-01T11:00:00+01:00');
        $this->runNow($automation->id, 'second');

        $this->assertDatabaseCount('automation_runs', 2);
    }

    public function test_a_run_asked_for_moves_a_time_its_limit_does_not_allow_yet(): void
    {
        $this->actor();

        $repeat = RepeatData::from(['type' => RepeatType::EveryDay]);
        $automation = $this->automationAt('2027-02-01T10:30', repeat: $repeat, limit: Limit::Hourly);

        $this->travelTo('2027-02-01T10:00:00+01:00');

        $this->runNow($automation->id, 'first');

        $kept = $this->stored($automation->id);

        $this->assertTrue(self::moment($kept->next_at->get())->equalTo('2027-02-01T11:00:00+01:00'));
        $this->assertTrue(self::moment($kept->slot_at->get())->equalTo('2027-02-01T10:30:00+01:00'));
    }

    public function test_the_one_run_of_an_automation_stays_used_after_a_switch(): void
    {
        $this->actor();

        $repeat = RepeatData::from(['type' => RepeatType::EveryDay]);
        $automation = $this->automationAt('2027-02-01T10:30', repeat: $repeat, limit: Limit::Once);

        $this->runNow($automation->id, 'first');

        $done = $this->stored($automation->id);

        $this->assertSame(AutomationStatus::Done, $done->status);
        $this->assertTrue($done->next_at->isEmpty());
        $this->assertRefused('automation.used_once', $automation->id, 'second');

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(false, $done->version)));

        $this->assertRefused('automation.used_once', $automation->id, 'second');

        $this->assertDatabaseCount('fixture_bookmarks', 1);
    }

    public function test_the_history_keeps_the_newest_runs_of_each_automation(): void
    {
        $this->actor();

        $this->dispatch(new UpdateSettingCommand(HistoryPruner::KEPT, 2));

        $first = $this->automationAt('2027-02-01T10:30');
        $second = $this->automationAt('2027-02-01T10:30');

        $this->runNow($second->id, 'other');

        foreach (['1', '2', '3', '4'] as $key) {
            $this->runNow($first->id, $key);
        }

        $kept = $this->stored($first->id)->runs()->oldest('id')->pluck('occurrence')->all();

        $this->assertSame(['now:3', 'now:4'], $kept);
        $this->assertSame(1, $this->stored($second->id)->runs()->count());
    }

    /**
     * The run of the request to run now.
     */
    private function runNow(string $automationId, string $requestKey): AutomationRunResource
    {
        return $this->dispatch(new RunAutomationNowCommand($automationId, RunNowData::new($requestKey)));
    }

    /**
     * Asserts the request is refused for the reason, and makes no run.
     */
    private function assertRefused(string $refusal, string $automationId, string $requestKey): void
    {
        $before = AutomationRun::query()->count();

        try {
            $this->runNow($automationId, $requestKey);

            $this->fail('It ran.');
        } catch (AutomationRefused $refused) {
            $this->assertSame($refusal, $refused->refusal);
        }

        $this->assertDatabaseCount('automation_runs', $before);
    }
}
