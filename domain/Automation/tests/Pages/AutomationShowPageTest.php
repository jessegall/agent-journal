<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Http\Pages\AutomationShowPage;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(AutomationShowPage::class)]
final class AutomationShowPageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_opening_the_rule_loads_its_chat_and_its_existing_history_and_delete_actions(): void
    {
        $viewer = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create('Release', $viewer);
        $automation = $this->automationIn($chat->id);
        $url = route('automations.show', $automation->id);

        $page = $this->get($url)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('selectedKey', $automation->id)
            ->where('automationReader.automation.id', $automation->id)
            ->where('automationReader.openChat.href', route('chats.show', $chat->id))
            ->where('automationReader.automations.canChange', true)
            ->where('automationReader.readerLabel', "Automation {$automation->number}")
            ->where('automationReader.automation.when', '“Ready”')
            ->where('automationHistory.runs', []));

        $history = $this->getJson(route('automations.history', $automation->id))->assertOk();

        $this->assertSame($history->json('runNow.href'), $page->inertiaProps('automationHistory.runNow.href'));

        $this->from($url)->post($history->json('runNow.href'))->assertRedirect($url);

        $this->get($url)->assertInertia(static fn (AssertableInertia $page) => $page->has('automationHistory.runs', 1));

        $this->getJson(route('automations.history', $automation->id))->assertJsonCount(1, 'runs');

        $delete = $page->inertiaProps('automationReader.automation.delete.href');

        $this->from($url)->post($delete)->assertRedirect(route('automations.index'));

        $this->assertDatabaseMissing('automations', ['id' => $automation->id]);
    }

    public function test_a_hidden_rule_has_no_reader_or_history(): void
    {
        $maker = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create('Private', $maker);
        $automation = $this->automationIn($chat->id);

        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('automations.show', $automation->id))->assertNotFound();
        $this->getJson(route('automations.history', $automation->id))->assertNotFound();
    }

    public function test_an_event_rule_shows_the_saved_task_action_in_the_reader(): void
    {
        $viewer = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create('Release', $viewer);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));
        $place = RecordReference::to(Inbox::class, $chat->id);
        $trigger = EventTriggerData::from(['key' => 'tasks.completed']);

        $action = ChosenActionData::from([
            'key' => 'tasks.create',
            'input' => [
                'title' => 'Check the release',
                'holder' => $viewer->actorId(),
                'project' => $project->id,
            ],
        ]);

        $data = CreateAutomationData::new('Release watch', $place->toText(), $trigger, $action);
        $rule = $this->dispatch(new CreateAutomationCommand($data));

        $this->get(route('automations.show', $rule->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('automationReader.automation.trigger.eventKey', 'tasks.completed')
            ->where('automationReader.automation.trigger.line', __('tasks.automation.completed'))
            ->where('automationReader.automation.actionInput.project', $project->id)
            ->where('automationReader.automation.actionDetails', static fn ($details) => $details->contains('Website')));
    }

    public function test_editing_from_the_reader_keeps_the_selected_rule_and_its_list_filter(): void
    {
        $viewer = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create('Release', $viewer);
        $rule = $this->automationIn($chat->id);

        $url = route('automations.show', [
            'automation' => $rule->id,
            'state' => 'on',
        ]);

        $page = $this->get($url)->assertOk();
        $update = $page->inertiaProps('automationReader.automation.updateHref');

        $this->from($url)->post($update, [
            'title' => 'Shipping watch',
            'trigger' => [
                'type' => 'said',
                'phrase' => 'Ship',
            ],
            'action' => [
                'key' => 'chat.send_message',
                'input' => ['text' => 'Shipped'],
            ],
            'version' => $rule->version,
        ])->assertRedirect($url)->assertSessionHasNoErrors();

        $this->get($url)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('selectedKey', $rule->id)
            ->where('automationReader.automation.title', 'Shipping watch')
            ->where('automationReader.automation.version', $rule->version + 1));
    }

    public function test_the_responsible_viewer_can_approve_or_decline_from_the_reader(): void
    {
        $viewer = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $home = $inboxes->create('Release', [$viewer, $agent]);
        $destination = $inboxes->create('Office', [$viewer, $agent]);

        $this->workInRun($agent, $home->id);

        foreach ([
            'approve' => ReachDecision::Approved,
            'decline' => ReachDecision::Declined,
        ] as $answer => $decision) {
            $rule = $this->asActor(
                $agent,
                fn (): AutomationResource => $this->automationIn($home->id, $destination->id),
            );

            $url = route('automations.show', $rule->id);

            $pending = $this->get($url)->assertInertia(static fn (AssertableInertia $page) => $page
                ->where('automationReader.automation.status', AutomationStatus::NeedsYou->label())
                ->has('automationReader.automation.approve.href')
                ->has('automationReader.automation.decline.href'));

            $address = $pending->inertiaProps("automationReader.automation.{$answer}.href");

            $this->from($url)->post($address)->assertRedirect($url);

            $this->assertSame($decision, Automation::query()->findOrFail($rule->id)->decision);
        }
    }

    /**
     * Makes an automation to send a message when the trigger matches.
     */
    private function automationIn(string $chat, string $destination = ''): AutomationResource
    {
        $place = RecordReference::to(Inbox::class, $chat);

        $input = $destination === '' ? ['text' => 'Summary'] : [
            'text' => 'Summary',
            'to' => $destination,
        ];

        $action = ChosenActionData::from([
            'key' => 'chat.send_message',
            'input' => $input,
        ]);

        $data = CreateAutomationData::new('Release watch', $place->toText(), SaidTriggerData::word('Ready'), $action);

        return $this->dispatch(new CreateAutomationCommand($data));
    }
}
