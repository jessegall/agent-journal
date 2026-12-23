<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Jobs;

use App\Engine\Bus\Data\CauseData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\StartSaidAutomations;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\DeskCalled;
use Domain\Automation\Tests\Support\MakesAutomations;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\EngineTestCase;

#[CoversClass(StartSaidAutomations::class)]
#[CoversClass(SaidTriggerData::class)]
final class StartSaidAutomationsTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_an_automation_runs_once_each_time_its_words_are_said_and_goes_on_waiting(): void
    {
        $this->actor();

        $automation = $this->automationOn(SaidTriggerData::word('blocked'));

        $this->assertTrue($automation->nextAt->isEmpty());

        $this->say('It is unblocked');
        $this->assertDatabaseCount('automation_runs', 0);

        $this->say('Blocked! Really blocked.', '1');
        $this->say('Blocked! Really blocked.', '1');
        $this->say('Blocked again', '2');

        $this->assertSame(
            ['call:1', 'call:2'],
            AutomationRun::query()->oldest('id')->pluck('occurrence')->all(),
        );
        $this->assertSame([RunStatus::Succeeded, RunStatus::Succeeded], $this->endings());
        $this->assertDatabaseCount('notifications', 2);

        $stored = $this->stored($automation->id);

        $this->assertSame(AutomationStatus::On, $stored->status);
        $this->assertSame(1, $stored->version);
    }

    public function test_only_the_one_who_has_to_say_it_sets_it_off(): void
    {
        $sam = $this->actor();

        $this->automationOn(SaidTriggerData::word('blocked')->by($this->newActor()->actorId()), 'For somebody else');
        $forSam = $this->automationOn(SaidTriggerData::word('blocked')->by($sam->actorId()), 'For Sam');

        $this->say('Blocked');

        $this->assertSame($forSam->id, AutomationRun::query()->sole()->automation_id);
    }

    public function test_one_that_is_off_or_waits_for_other_words_by_now_does_not_run(): void
    {
        $this->actor();

        $off = $this->automationOn(SaidTriggerData::word('blocked'));
        $changed = $this->automationOn(SaidTriggerData::word('blocked'));
        $values = UpdateAutomationData::new('Other', SaidTriggerData::word('done'), self::action(), 1);

        $this->dispatch(new SwitchAutomationCommand($off->id, SwitchAutomationData::new(false, 1)));
        $this->dispatch(new UpdateAutomationCommand($changed->id, $values));

        $this->say('Blocked');
        $this->assertDatabaseCount('automation_runs', 0);

        $this->say('Done');
        $this->assertSame($changed->id, AutomationRun::query()->sole()->automation_id);
    }

    public function test_an_automation_does_not_go_off_again_in_a_chain_it_took_part_in_and_says_so_once(): void
    {
        $this->actor();

        $automation = $this->automationOn(SaidTriggerData::word('blocked'));
        $cause = CauseData::startedBy('run', "automation:{$automation->id}");

        $this->say('Blocked', '1', new Some($cause));
        $this->say('Blocked', '2', new Some($cause->followedBy('automation:other')));

        $run = AutomationRun::query()->sole();

        $this->assertSame(RunStatus::Stopped, $run->status);
        $this->assertSame(__('automation.run.own_doing'), $run->reason->get());
        $this->assertDatabaseCount('notifications', 0);
        $this->assertSame(AutomationStatus::On, $this->stored($automation->id)->status);

        $this->say('Blocked', '3');

        $this->assertSame([RunStatus::Stopped, RunStatus::Succeeded], $this->endings());
    }

    public function test_a_chain_of_ten_steps_goes_no_further(): void
    {
        $this->actor();
        $this->automationOn(SaidTriggerData::word('blocked'));

        $this->say('Blocked', '1', new Some(new CauseData('run', ['automation:other'], CauseData::LIMIT - 1)));
        $this->say('Blocked', '2', new Some(new CauseData('longer', ['automation:other'], CauseData::LIMIT)));

        $this->assertSame([RunStatus::Succeeded, RunStatus::Stopped], $this->endings());
    }

    /**
     * Says the words at the desk of the acting actor.
     *
     * @param  string  $text
     * @param  string  $callId
     * @param  Option<CauseData>  $cause
     */
    private function say(string $text, string $callId = '1', Option $cause = new None()): void
    {
        $event = new DeskCalled($callId, $this->current()->actor()->actorId(), $text, $cause);

        $this->app->call([new StartSaidAutomations($event), 'handle']);
    }

    /**
     * How each run ended, the first one first.
     *
     * @return list<RunStatus>
     */
    private function endings(): array
    {
        return AutomationRun::query()->oldest('id')->get()->pluck('status')->all();
    }
}
