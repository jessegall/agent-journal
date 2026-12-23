<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Http\Pages\AutomationsIndexPage;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Resources\AutomationResource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(AutomationsIndexPage::class)]
final class AutomationsIndexPageTest extends EngineTestCase
{
    public function test_it_groups_the_visible_automations_and_filters_by_chat_state_and_maker(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create('Release', $viewer);
        $second = $inboxes->create('Office', $viewer);
        $rule = $this->automationIn($first->id);
        $paused = $this->automationIn($second->id);
        $data = SwitchAutomationData::new(false, $paused->version);

        $this->dispatch(new SwitchAutomationCommand($paused->id, $data));

        $other = $this->newActor();
        $hidden = $inboxes->create('Private chat', $other);

        $this->asActor($other, fn (): AutomationResource => $this->automationIn($hidden->id));

        $this->asActor($other, function () use ($first, $inboxes, $other): void {
            $inboxes->addMember($first->id, $other->actorId());

            $this->automationIn($first->id);
        });

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('list/Index')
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

    public function test_reading_more_automations_and_chats_uses_the_same_number_of_queries(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $home = $inboxes->create('First home', $viewer);
        $destination = $inboxes->create('First destination', $viewer);
        $completed = EventTriggerData::from(['key' => 'tasks.completed']);

        $this->automationIn($home->id, [
            'text' => 'Summary',
            'to' => $destination->id,
        ], $completed);

        $this->get('/automations')->assertOk();

        $one = $this->queriesForIndex(1);

        for ($number = 1; $number <= 9; $number++) {
            $more = $inboxes->create("Home {$number}", $viewer);
            $destination = $inboxes->create("Destination {$number}", $viewer);
            $answered = EventTriggerData::from(['key' => 'questions.answered']);

            $this->automationIn($more->id, [
                'text' => 'Summary',
                'to' => $destination->id,
            ], $answered);
        }

        $this->assertGreaterThan(0, $one);
        $this->assertSame($one, $this->queriesForIndex(10));

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', __('tasks.automation.completed'))
            ->where('results.items.1.label', __('questions.automation.answered')));
    }

    public function test_search_matches_visible_definitions_and_does_not_reveal_a_private_definition(): void
    {
        $maker = $this->actor();
        $viewer = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $home = $inboxes->create('Release', [$maker, $viewer]);
        $destination = $inboxes->create('Private', $maker);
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
            ->where('results.items.0.line', null));

        $this->get('/automations?search=Ready')->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $visible->id));
    }

    public function test_search_only_matches_a_check_title_for_someone_allowed_to_run_it(): void
    {
        Queue::fake([PerformCheck::class]);
        $maker = $this->actor();
        $viewer = $this->newActor();
        $home = $this->domain(InboxesApi::class)->create('Release', [$maker, $viewer]);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Private site')));
        $trigger = new CheckTriggerData("project:{$project->id}", 'check-release');
        $action = ChosenActionData::from(['key' => 'chat.send_message', 'input' => ['text' => '{output}']]);
        $data = CreateAutomationData::new('', "inbox:{$home->id}", $trigger, $action);
        $check = $this->dispatch(new CreateAutomationCommand($data));
        $this->dispatch(new RunCheckCommand($check->id, $check->version));

        $this->get('/automations?search=check-release')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $check->id)
            ->where('results.items.0.checkedAt', static fn (mixed $at): bool => is_string($at))
            ->where('results.items.0.iconStatusLabel', __('automation.check.status.running')));

        $this->actingAs($viewer);
        $this->current()->actAs($viewer);

        $this->get('/automations?search=check-release')->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 0));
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
