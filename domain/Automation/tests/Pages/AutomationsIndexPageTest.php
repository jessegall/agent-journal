<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Enums\IconStatus;
use Closure;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Http\Pages\AutomationsIndexPage;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AutomationsIndexPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class AutomationsIndexPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MakesAutomations;
    use MakesDrafts;
    use SeedsInbox;

    public function test_it_groups_the_visible_automations_and_filters_by_chat_state_and_maker(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $this->openInbox('Release', $viewer);
        $second = $this->openInbox('Office', $viewer);
        $rule = $this->automationIn($first->id);
        $paused = $this->automationIn($second->id);
        $data = SwitchAutomationData::new(false, $paused->version);

        $this->dispatch(new SwitchAutomationCommand($paused->id, $data));

        $other = $this->newActor();
        $hidden = $this->openInbox('Private chat', $other);

        $this->asActor($other, fn (): AutomationResource => $this->automationIn($hidden->id));

        $this->asActor($other, function () use ($first, $inboxes, $other): void {
            $inboxes->addMember($first->id, $other->actorId());

            $this->automationIn($first->id);
        });

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('automation/Index')
            ->has('results.items', 3)
            ->where('results.sections.0.label', 'Release')
            ->where('results.sections.0.total', 2)
            ->where('results.sections.1.label', 'Office')
            ->has('filters.groups.0.choices', 3)
            ->has('filters.groups.2.choices', 3));

        $query = http_build_query([
            'chat' => $rule->place,
            'state' => 'on',
            'maker' => $viewer->actorId(),
        ]);

        $this->get("/automations?{$query}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $rule->id)
            ->where('results.sections.0.total', 1)
            ->where('results.items.0.href', route('automations.show', $rule->id)."?{$query}"));

        $this->get('/automations?state=off')->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $paused->id));
    }

    public function test_the_makers_to_filter_by_are_read_once_for_the_first_page(): void
    {
        $viewer = $this->actor();
        $home = $this->openInbox('Release', $viewer);

        $this->automationIn($home->id);

        $queries = $this->queriesOn('automations', fn () => $this->get('/automations')->assertOk());
        $makerReads = preg_grep('/^select distinct "actor_id"/', $queries);

        $this->assertCount(1, $makerReads);
    }

    public function test_reading_more_automations_and_chats_uses_the_same_number_of_queries(): void
    {
        $viewer = $this->actor();
        $home = $this->openInbox('First home', $viewer);
        $destination = $this->openInbox('First destination', $viewer);

        $this->automationIn($home->id, [
            'text' => 'Summary',
            'to' => $destination->id,
        ]);

        $this->get('/automations')->assertOk();

        $one = $this->queriesForIndex(1);

        for ($number = 1; $number <= 9; $number++) {
            $more = $this->openInbox("Home {$number}", $viewer);
            $destination = $this->openInbox("Destination {$number}", $viewer);

            $this->automationIn($more->id, [
                'text' => 'Summary',
                'to' => $destination->id,
            ]);
        }

        $this->assertGreaterThan(0, $one);
        $this->assertSame($one, $this->queriesForIndex(10));
    }

    public function test_the_list_reads_the_drafts_on_top_in_one_query(): void
    {
        $home = $this->openInbox('Draft home', $this->actor());

        $this->draftIn("inbox:{$home->id}", self::completeFields('Draft 1'));
        $this->draftIn("inbox:{$home->id}", self::completeFields('Draft 2'));

        $queries = $this->queriesOn('automation_drafts', fn () => $this->get('/automations')
            ->assertInertia(static fn (AssertableInertia $page) => $page
                ->has('results.items', 2)
                ->where('results.total', 2)));

        $draftReads = array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'select *'));

        $this->assertCount(1, $draftReads);
    }

    public function test_search_matches_visible_definitions_and_does_not_reveal_a_private_definition(): void
    {
        $maker = $this->actor();
        $viewer = $this->newActor();
        $home = $this->openInbox('Release', [$maker, $viewer]);
        $destination = $this->openInbox('Private', $maker);
        $visible = $this->automationIn($home->id);

        $private = $this->automationIn($home->id, [
            'text' => 'Private delivery',
            'to' => $destination->id,
        ]);

        $this->actingAs($viewer);

        $this->current()->actAs($viewer);

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $private->id)
            ->where('results.items.0.label', __('automation.restricted'))
            ->where('results.items.0.when', null)
            ->where('results.items.0.what', null));

        $this->get('/automations?search=Ready')->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $visible->id));
    }

    public function test_search_only_matches_a_check_title_for_someone_allowed_to_run_it(): void
    {
        Queue::fake([PerformCheck::class]);

        $maker = $this->actor();
        $viewer = $this->newActor();
        $home = $this->openInbox('Release', [$maker, $viewer]);
        $trigger = new CheckTriggerData($this->deskOf($maker), 'check-release');

        $action = ChosenActionData::from([
            'key' => 'chat.send_message',
            'input' => ['text' => '{output}'],
        ]);

        $data = CreateAutomationData::new('', "inbox:{$home->id}", $trigger, $action);
        $check = $this->dispatch(new CreateAutomationCommand($data));

        $this->dispatch(new RunCheckCommand($check->id, $check->version));

        $this->get('/automations?search=check-release')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $check->id)
            ->where('results.items.0.at', is_string(?))
            ->where('results.items.0.iconStatusLabel', __('automation.check.status.running')));

        $this->actingAs($viewer);

        $this->current()->actAs($viewer);

        $this->get('/automations?search=check-release')->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 0));
    }

    /**
     * @param  Closure(): TriggerData  $trigger
     */
    #[DataProvider('shownTriggers')]
    public function test_a_row_shows_its_name_what_it_waits_for_and_what_it_does(Closure $trigger, string $when): void
    {
        $this->travelTo('2027-02-01T09:00:00+01:00');

        $home = $this->openInbox('Release', $this->actor());

        $this->automationIn($home->id, trigger: $trigger());

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', 'Release watch')
            ->where('results.items.0.when', $when)
            ->where('results.items.0.what', __('automation.chat.send_message.label'))
            ->where('results.items.0.iconStatus', null)
            ->where('results.items.0.iconStatusLabel', null)
            ->where('results.items.0.isPaused', false));
    }

    /**
     * Each trigger with the words it has in the list.
     *
     * @return array<string, array{Closure(): TriggerData, string}>
     */
    public static function shownTriggers(): array
    {
        return [
            'words' => [static fn () => SaidTriggerData::word('stuck'), '“stuck”'],
            'one time' => [static fn () => self::time(RepeatType::Once), '1 Mar 2027 09:00'],
            'every day' => [static fn () => self::time(RepeatType::EveryDay), 'Every day 09:00'],
            'weekdays' => [static fn () => self::time(RepeatType::Weekdays), 'Weekdays 09:00'],
            'one day of the week' => [static fn () => self::time(RepeatType::ChosenDays, [5]), 'Fridays 09:00'],
            'more days' => [static fn () => self::time(RepeatType::ChosenDays, [1, 3]), 'Mon, Wed 09:00'],
            'hours' => [static fn () => self::time(RepeatType::Hours), 'Every hour'],
            'minutes' => [static fn () => self::time(RepeatType::Minutes), 'Every 15 minutes'],
        ];
    }

    public function test_a_row_ends_with_its_next_time_and_after_a_failure_with_when_it_failed(): void
    {
        $this->travelTo('2027-02-01T09:00:00+01:00');

        $home = $this->openInbox('Release', $this->actor());
        $rule = $this->automationIn($home->id, trigger: self::time(RepeatType::EveryDay));

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.iconStatusLabel', null)
            ->where('results.items.0.at', '2027-03-01T08:00:00Z'));

        $run = $this->dispatch(new RunAutomationNowCommand($rule->id, RunNowData::new('first')));

        AutomationRun::query()->findOrFail($run->id)->fail(FailureData::from(['reason' => 'Agent did not start']));

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.iconStatus', IconStatus::Failed->value)
            ->where('results.items.0.iconStatusLabel', RunStatus::Failed->label())
            ->where('results.items.0.at', '2027-02-01T08:00:00Z'));
    }

    public function test_a_row_of_an_automation_that_is_off_is_paused(): void
    {
        $home = $this->openInbox('Release', $this->actor());
        $rule = $this->automationIn($home->id);

        $this->dispatch(new SwitchAutomationCommand($rule->id, SwitchAutomationData::new(false, $rule->version)));

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.isPaused', true)
            ->where('results.items.0.iconStatusLabel', AutomationStatus::Off->label())
            ->where('results.items.0.at', null));
    }

    /**
     * Nine in the morning of the first of March in Amsterdam, and how it comes back.
     *
     * @param  RepeatType  $type
     * @param  list<int>  $days
     */
    private static function time(RepeatType $type, array $days = []): TimeTriggerData
    {
        return TimeTriggerData::from([
            'localTime' => '2027-03-01T09:00',
            'timezone' => 'Europe/Amsterdam',
            'repeat' => [
                'type' => $type,
                'days' => $days,
            ],
        ]);
    }

    /**
     * The queries used to render the full index response.
     */
    private function queriesForIndex(int $total): int
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        try {
            $this->get('/automations')->assertInertia(
                static fn (AssertableInertia $page) => $page->has('results.items', $total),
            );

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }
    }

    /**
     * An automation made by the acting user.
     *
     * @param  string  $chat
     * @param  array{text: string, to?: string}  $input
     * @param  TriggerData  $trigger
     */
    private function automationIn(
        string $chat,
        array $input = ['text' => 'Summary'],
        TriggerData $trigger = new SaidTriggerData('Ready'),
    ): AutomationResource {
        $place = RecordReference::to(Inbox::class, $chat);

        $action = ChosenActionData::from([
            'key' => 'chat.send_message',
            'input' => $input,
        ]);

        $data = CreateAutomationData::new('Release watch', $place->toText(), $trigger, $action);

        return $this->dispatch(new CreateAutomationCommand($data));
    }
}
