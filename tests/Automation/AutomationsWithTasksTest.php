<?php

declare(strict_types=1);

namespace Tests\Automation;

use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Mcp\JournalServer;
use Domain\Automation\Actions\SendMessage;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftGapFinder;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\ReadsAutomationsCard;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Data\CreateProjectData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ActionRegistry::class)]
final class AutomationsWithTasksTest extends EngineTestCase
{
    use AutomatesChats;
    use MakesDrafts;
    use ReadsAutomationsCard;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_an_event_in_another_chat_waits_for_approval_and_runs_only_while_the_source_is_accessible(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $home = $this->inboxWith($user, $agent);
        $source = $this->inboxWith($user, $agent);
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Finish release')));
        $subject = RecordReference::to(Task::class, $task->id);
        $place = RecordReference::to(Inbox::class, $source->id);

        $this->dispatch(new CreateLinkCommand($subject->toText(), $place->toText()));

        $this->workInRun($agent, $home->id);

        Queue::fake([ReplyToMessage::class]);

        $this->asActor($agent, function () use ($place, $subject): void {
            JournalServer::tool(CreateAutomationTool::class, [
                'title' => 'Watch the release',
                'requestKey' => 'event-reach',
                'place' => $place->toText(),
                'trigger' => [
                    'type' => 'event',
                    'key' => 'tasks.completed',
                    'subject' => $subject->toText(),
                ],
                'action' => [
                    'key' => SendMessage::KEY,
                    'input' => ['text' => 'Release complete'],
                ],
            ])->assertHasNoErrors();
        });

        $rule = Automation::query()->sole();

        $this->assertSame(ReachDecision::Pending, $rule->decision);
        $this->assertSame($source->id, $this->reachCardIn($home->id)['items'][0]['source']['value']);

        $done = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed));
        $reopen = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Open));

        $this->dispatch($done);

        $this->assertSame(0, $rule->runs()->count());

        $pending = $this->reachCardIn($home->id)['items'][0];

        $this->fromChat($home->id)->post($pending['approve']['href'])->assertSessionHasNoErrors();

        $this->dispatch($reopen);
        $this->dispatch($done);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $home->id,
            'body' => 'Release complete',
        ]);

        $this->assertSame(1, $rule->runs()->count());

        $this->dispatch(new RemoveInboxMemberCommand($source->id, $agent->actorId()));
        $this->assertSame(ReachDecision::Pending, $rule->refresh()->decision);

        $this->dispatch($reopen);
        $this->dispatch($done);

        $this->assertSame(1, $rule->runs()->count());
    }

    public function test_a_task_for_the_maker_is_local_and_the_approval_card_shows_another_assignee(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $assignee = $this->newActor();
        $home = $this->inboxWith($user, $agent);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));

        $working = $this->createStub(WorkingProjectReader::class);
        $working->method('projectOf')->willReturn(new Some($project->id));
        $this->app->instance(WorkingProjectReader::class, $working);

        $this->workInRun($agent, $home->id);

        Queue::fake([ReplyToMessage::class]);

        $this->asActor($agent, function () use ($agent, $assignee, $project): void {
            foreach ([
                'own' => $agent->actorId(),
                'assigned' => $assignee->actorId(),
            ] as $request => $holder) {
                JournalServer::tool(CreateAutomationTool::class, [
                    'title' => $request,
                    'requestKey' => $request,
                    'trigger' => [
                        'type' => 'said',
                        'phrase' => 'Ready',
                    ],
                    'action' => [
                        'key' => 'tasks.create',
                        'input' => [
                            'title' => $request,
                            'holder' => $holder,
                            'project' => $project->id,
                        ],
                    ],
                ])->assertHasNoErrors();
            }
        });

        $items = array_column($this->reachCardIn($home->id)['items'], null, 'title');

        $this->assertNull($items['own']['approve']);
        $this->assertSame(AutomationStatus::On->label(), $items['own']['status']);
        $this->assertSame(AutomationStatus::NeedsYou->label(), $items['assigned']['status']);
        $this->assertContains($assignee->name(), $items['assigned']['actionDetails']);
        $this->assertNotNull($items['assigned']['approve']);

        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($home->id, 'Ready');

        $this->assertDatabaseHas('tasks', [
            'title' => 'own',
            'holder_actor_id' => $agent->actorId(),
        ]);

        $this->assertDatabaseMissing('tasks', ['title' => 'assigned']);

        $this->fromChat($home->id)->post($items['assigned']['approve']['href'])->assertSessionHasNoErrors();

        $inboxes->send($home->id, 'Ready');

        $this->assertDatabaseHas('tasks', [
            'title' => 'assigned',
            'holder_actor_id' => $assignee->actorId(),
        ]);
    }

    public function test_the_card_saves_and_shows_the_values_of_a_task_action(): void
    {
        $actor = $this->actor();
        $chat = $this->inboxWith($actor);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));
        $card = $this->automationsIn($chat->id);
        $choices = $this->choicesIn($chat->id);
        $actions = array_column($choices['actions'], null, 'value');

        $fields = array_column($actions['tasks.create']['fields'], 'name');

        $this->assertSame(['title', 'brief', 'holder', 'project'], $fields);
        $this->assertContains('tasks.completed', array_column($choices['events'], 'value'));
        $this->assertContains('questions.answered', array_column($choices['events'], 'value'));

        $input = [
            'title' => 'Check the release',
            'brief' => 'Record the result.',
            'holder' => $actor->actorId(),
            'project' => $project->id,
        ];

        $this->fromChat($chat->id)->post(self::creationAddress(), [
            'title' => 'Release watch',
            'place' => $card['place'],
            'trigger' => [
                'type' => 'event',
                'key' => 'tasks.completed',
            ],
            'action' => [
                'key' => 'tasks.create',
                'input' => $input,
            ],
        ])->assertSessionHasNoErrors();

        $made = $this->automationsIn($chat->id)['items'][0];

        $this->assertSame('tasks.completed', $made['trigger']['eventKey']);
        $this->assertEquals($input, $made['actionInput']);
        $this->assertContains($project->name, $made['actionDetails']);
    }

    public function test_an_event_rule_shows_the_saved_task_action_in_the_reader(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Release', $viewer);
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

    public function test_the_form_of_a_chat_offers_to_make_a_task_and_to_wait_for_one(): void
    {
        $choices = $this->choicesIn($this->inboxWith($this->actor())->id);
        $actions = array_column($choices['actions'], null, 'value');

        $this->assertContains('tasks.completed', array_column($choices['events'], 'value'));
        $this->assertSame('for', $actions['tasks.create']['joints']['holder']);
        $this->assertSame('todos', $actions['tasks.create']['icon']);
    }

    public function test_a_draft_that_makes_a_task_names_what_is_left_of_it(): void
    {
        $this->travelTo('2027-02-01T09:00:00+01:00');

        $home = RecordReference::to(Inbox::class, '01chat');

        $definition = new DraftDefinition([
            ...self::completeFields(),
            'action' => [
                'key' => 'tasks.create',
                'input' => ['title' => 'Look'],
            ],
        ]);

        $left = $this->app->make(DraftGapFinder::class)->in($definition, $home);

        $this->assertSame(['action.input.holder', 'action.input.project'], $left);
    }

    public function test_the_list_names_the_event_of_another_domain_with_its_icon(): void
    {
        $chat = $this->openInbox('Release', $this->actor());
        $place = RecordReference::to(Inbox::class, $chat->id)->toText();

        $action = ChosenActionData::from([
            'key' => SendMessage::KEY,
            'input' => ['text' => 'Summary'],
        ]);

        foreach (['questions.answered', 'tasks.completed'] as $key) {
            $trigger = EventTriggerData::from(['key' => $key]);
            $data = CreateAutomationData::new($key, $place, $trigger, $action);

            $this->dispatch(new CreateAutomationCommand($data));
        }

        $page = $this->get('/automations')->assertOk()->viewData('page');
        $items = array_column($page['props']['results']['items'], null, 'label');

        $this->assertSame(__('questions.automation.answered'), $items['questions.answered']['when']);
        $this->assertSame(__('tasks.automation.completed'), $items['tasks.completed']['when']);
        $this->assertSame(Icon::Todos->value, $items['tasks.completed']['icon']);
    }
}
