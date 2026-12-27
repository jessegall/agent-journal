<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Jobs;

use App\Engine\Bus\Data\ChainData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\StartSaidAutomations;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\DeskCalled;
use Domain\Automation\Tests\Support\DesksDomain;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Engine\Fixtures\OutsidersDomain;
use Tests\Fixtures\DockCards\BookmarksDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[CoversClass(SaidTriggerData::class)]
#[CoversClass(StartSaidAutomations::class)]
#[TestSubject(StartSaidAutomations::class)]
final class StartSaidAutomationsTest extends EngineTestCase
{
    use MakesAutomations;
    use SeedsOutsiders;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [BookmarksDomain::class, DesksDomain::class, OutsidersDomain::class];
    }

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
        $this->assertDatabaseCount('fixture_bookmarks', 2);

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

    #[WritesRecords('an automation in the chat of a test source, which takes no commands')]
    public function test_the_words_of_someone_of_another_journal_set_off_only_what_names_them(): void
    {
        $outsider = $this->outsider();
        $place = $this->deskOf($outsider);

        $this->actor();

        $this->automationOn(SaidTriggerData::word('blocked'), 'For anyone');

        $named = $this->automationOn(SaidTriggerData::word('blocked')->by($outsider->actorId()), 'For Bolt');

        Automation::query()->update(['place' => $place]);

        $this->app->call([new StartSaidAutomations(new DeskCalled('1', $outsider->actorId(), 'Blocked')), 'handle']);

        $this->assertSame($named->id, AutomationRun::query()->sole()->automation_id);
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
        $cause = ChainData::startedBy('run', "automation:{$automation->id}");

        $this->say('Blocked', '1', new Some($cause));
        $this->say('Blocked', '2', new Some($cause->followedBy('automation:other')));

        $run = AutomationRun::query()->sole();

        $this->assertSame(RunStatus::Stopped, $run->status);
        $this->assertSame(__('automation.run.own_doing'), $run->reason->get());
        $this->assertDatabaseCount('fixture_bookmarks', 0);
        $this->assertSame(AutomationStatus::On, $this->stored($automation->id)->status);

        $this->say('Blocked', '3');

        $this->assertSame([RunStatus::Stopped, RunStatus::Succeeded], $this->endings());
    }

    public function test_a_chain_of_ten_steps_goes_no_further(): void
    {
        $this->actor();
        $this->automationOn(SaidTriggerData::word('blocked'));

        $this->say('Blocked', '1', new Some(new ChainData('run', ['automation:other'], ChainData::LIMIT - 1)));
        $this->say('Blocked', '2', new Some(new ChainData('longer', ['automation:other'], ChainData::LIMIT)));

        $this->assertSame([RunStatus::Succeeded, RunStatus::Stopped], $this->endings());
    }

    public function test_a_word_uses_the_only_run_and_later_words_are_skipped_once_each(): void
    {
        $this->actor();

        $automation = $this->automationOn(SaidTriggerData::word('blocked'), limit: Limit::Once);

        $this->say('Blocked', '1');
        $this->say('Blocked', '2');
        $this->say('Blocked', '2');

        $this->assertSame([RunStatus::Succeeded, RunStatus::Skipped], $this->endings());
        $this->assertSame(AutomationStatus::Done, $this->stored($automation->id)->status);
        $this->assertDatabaseCount('fixture_bookmarks', 1);
    }

    #[DataProvider('elapsedLimits')]
    public function test_a_word_inside_the_limit_is_skipped_and_the_exact_boundary_can_run(
        Limit $limit,
        int $minutes,
    ): void {
        $this->actor();

        $automation = $this->automationOn(SaidTriggerData::word('blocked'), limit: $limit);

        $this->say('Blocked', '1');
        $this->travel($minutes - 1)->minutes();
        $this->say('Blocked', '2');
        $this->travel(1)->minute();
        $this->say('Blocked', '3');

        $this->assertSame([RunStatus::Succeeded, RunStatus::Skipped, RunStatus::Succeeded], $this->endings());

        $skipped = AutomationRun::query()->forOccurrence('call:2')->sole();

        $this->assertSame(RunCause::Said, $skipped->cause);
        $this->assertTrue($this->stored($automation->id)->next_at->isEmpty());
        $this->assertDatabaseCount('fixture_bookmarks', 2);
    }

    /**
     * The limits measured in elapsed time.
     *
     * @return array<string, array{Limit, int}>
     */
    public static function elapsedLimits(): array
    {
        return [
            'hourly' => [Limit::Hourly, 60],
            'daily' => [Limit::Daily, 1440],
        ];
    }

    /**
     * Says the words at the desk of the acting actor.
     *
     * @param  string  $text
     * @param  string  $callId
     * @param  Option<ChainData>  $cause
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
