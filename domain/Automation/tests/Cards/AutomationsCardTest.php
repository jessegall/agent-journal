<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Cards;

use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Mcp\JournalServer;
use Domain\Automation\Actions\SendMessage;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Http\Cards\AutomationsCard;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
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
use Inertia\Testing\ReloadRequest;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(AutomationsCard::class)]
final class AutomationsCardTest extends EngineTestCase
{
    use AutomatesChats;
    use MakesDrafts;
    use OpensCards;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_responsible_user_approves_from_the_card_and_leaving_the_destination_stops_the_rule(): void
    {
        [$home, $destination, $agentId] = $this->askToSendElsewhere();
        $pending = $this->reachCardIn($home)['items'][0];

        $this->assertSame(AutomationStatus::NeedsYou->label(), $pending['status']);
        $this->assertSame($destination, $pending['destination']['value']);
        $this->assertNotNull($pending['decline']);

        $this->fromChat($home)->post($pending['approve']['href'])->assertSessionHasNoErrors();

        $automation = Automation::query()->sole();

        $this->assertSame(ReachDecision::Approved, $automation->decision);
        $this->assertSame(AutomationStatus::On, $automation->status);

        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($home, 'Ready');

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $destination,
            'body' => 'Private delivery',
        ]);

        $this->dispatch(new RemoveInboxMemberCommand($destination, $agentId));

        $this->assertSame(AutomationStatus::NeedsYou, $automation->refresh()->status);
        $this->assertSame(ReachDecision::Pending, $automation->decision);

        $inboxes->send($home, 'Ready');

        $this->assertSame(1, $automation->runs()->count());
    }

    public function test_a_home_viewer_sees_no_private_definition_or_receipt(): void
    {
        $viewer = $this->newActor();
        [$home, $destination] = $this->askToSendElsewhere();
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->addMember($home, $viewer->actorId());

        $pending = $this->reachCardIn($home)['items'][0];

        $this->fromChat($home)->post($pending['approve']['href'])->assertSessionHasNoErrors();

        $inboxes->send($home, 'Ready');

        $this->actingAs($viewer);

        $this->current()->actAs($viewer);

        $shown = $this->reachCardIn($home);

        $this->assertTrue($shown['items'][0]['restricted']);
        $this->assertNull($shown['items'][0]['approve']);
        $this->assertNull($shown['items'][0]['text']);
        $this->assertNull($shown['items'][0]['destination']);
        $this->assertNotContains($destination, array_column($this->choicesIn($home)['destinations'], 'value'));

        $history = $this->getJson(route('automations.history', $pending['id']))->assertSuccessful();

        $history->assertJsonPath('runs', [])->assertJsonPath('runNow', null);
    }

    public function test_the_user_sees_which_agent_made_one_from_another_chat_and_can_stop_it(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $home = $this->inboxWith($user, $agent);
        $chat = $this->inboxWith($user, $this->agentActor());

        $this->workInRun($agent, $home->id);

        $this->asActor($agent, static function () use ($chat): void {
            JournalServer::tool(CreateAutomationTool::class, [
                'title' => 'Release watch',
                'requestKey' => 'watch-elsewhere',
                'chat' => $chat->id,
                'trigger' => [
                    'type' => 'said',
                    'phrase' => 'Ready',
                ],
                'action' => [
                    'key' => SendMessage::KEY,
                    'input' => ['text' => 'It is ready'],
                ],
            ])->assertHasNoErrors();
        });

        $this->assertSame([], $this->reachCardIn($home->id)['items']);

        $pending = $this->reachCardIn($chat->id)['items'][0];

        $this->assertSame(__('automation.page.made_by', ['name' => $agent->name()]), $pending['madeBy']);
        $this->assertSame(AutomationStatus::NeedsYou->label(), $pending['status']);

        $this->fromChat($chat->id)->post($pending['approve']['href'])->assertSessionHasNoErrors();

        $running = $this->reachCardIn($chat->id)['items'][0];

        $this->assertTrue($running['isOn']);

        $this->fromChat($chat->id)
            ->post($running['switch']['href'], $running['switch']['data'] ?? [])
            ->assertSessionHasNoErrors();

        $this->assertSame(AutomationStatus::Off, Automation::query()->sole()->status);
    }

    public function test_declining_keeps_the_automation_off(): void
    {
        [$home, $destination] = $this->askToSendElsewhere();
        $pending = $this->reachCardIn($home)['items'][0];

        $this->fromChat($home)->post($pending['decline']['href'])->assertSessionHasNoErrors();

        $automation = Automation::query()->sole();

        $this->assertSame(AutomationStatus::Off, $automation->status);
        $this->assertSame(ReachDecision::Declined, $automation->decision);

        $this->domain(InboxesApi::class)->send($home, 'Ready');

        $this->assertSame(0, $automation->runs()->count());
        $this->assertDatabaseMissing('messages', ['inbox_id' => $destination]);

        $this->getJson(route('automations.history', $automation->id))->assertJsonPath('runNow', null);
    }

    public function test_deleting_a_source_stops_a_users_own_automation(): void
    {
        $user = $this->actor();
        $home = $this->inboxWith($user);
        $source = $this->inboxWith($user);
        $card = $this->reachCardIn($home->id);

        $this->fromChat($home->id)->post(self::creationAddress(), [
            'title' => 'Release watch',
            'place' => $card['place'],
            'trigger' => [
                'type' => 'said',
                'phrase' => 'Ready',
                'source' => $source->id,
            ],
            'action' => [
                'key' => SendMessage::KEY,
                'input' => ['text' => 'Private delivery'],
            ],
        ])->assertSessionHasNoErrors();

        $automation = Automation::query()->sole();

        $this->assertSame(ReachDecision::None, $automation->decision);

        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($home->id, 'Ready');

        $this->assertSame(0, $automation->runs()->count());

        $inboxes->send($source->id, 'Ready');

        $this->assertSame(1, $automation->runs()->count());

        $this->dispatch(new DeleteInboxCommand($source->id));

        $this->assertSame(AutomationStatus::NeedsYou, $automation->refresh()->status);
    }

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

        $this->mock(WorkingProjectReader::class)->shouldReceive('projectOf')->andReturn(new Some($project->id));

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

    public function test_a_draft_is_started_and_turned_on_without_leaving_the_chat(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $drafts = $this->draftsIn($chat->id);

        $this->assertSame([], $drafts['drafts']);
        $this->assertCount(5, $drafts['examples']);

        $this->fromChat($chat->id)
            ->post($drafts['createHref'], [
                'place' => $drafts['place'],
                'fields' => self::completeFields(),
            ])
            ->assertRedirect(route('chats.show', $chat->id));

        $draft = $this->draftsIn($chat->id)['drafts'][0];

        $this->assertSame([], $draft['left']);

        $this->fromChat($chat->id)
            ->post($draft['turnOn']['href'])
            ->assertRedirect(route('chats.show', $chat->id));

        $this->assertSame([], $this->draftsIn($chat->id)['items']);
        $this->assertCount(1, $this->reachCardIn($chat->id)['items']);
    }

    /**
     * The drafts of the card, read as the browser does when opening it.
     *
     * @return array<string, mixed>
     */
    private function draftsIn(string $home): array
    {
        return $this->reloadedCard($home)['drafts'];
    }

    /**
     * @return array{string, string, string}
     */
    private function askToSendElsewhere(): array
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $home = $this->inboxWith($user, $agent);
        $destination = $this->inboxWith($user, $agent);

        $this->workInRun($agent, $home->id);

        Queue::fake([ReplyToMessage::class]);

        $this->asActor($agent, static function () use ($destination): void {
            JournalServer::tool(CreateAutomationTool::class, [
                'title' => 'Private watch',
                'requestKey' => 'private-watch',
                'trigger' => [
                    'type' => 'said',
                    'phrase' => 'Ready',
                ],
                'action' => [
                    'key' => SendMessage::KEY,
                    'input' => [
                        'text' => 'Private delivery',
                        'to' => $destination->id,
                    ],
                ],
            ])->assertHasNoErrors();
        });

        return [$home->id, $destination->id, $agent->actorId()];
    }

    /**
     * The automations of the card.
     *
     * @return array<string, mixed>
     */
    private function reachCardIn(string $home): array
    {
        return $this->reloadedCard($home)['automations'];
    }

    /**
     * Reads only the card, as the browser does when opening it.
     *
     * @return array<string, mixed>
     */
    private function reloadedCard(string $home): array
    {
        $url = route('chats.show', $home);
        $name = AutomationsCard::contentName();
        $reload = new ReloadRequest($url, 'chat/Chat', '', only: $name, app: $this->app);
        $page = $reload()->assertSuccessful()->viewData('page');

        return data_get($page['props'], $name);
    }

    public function test_the_form_of_the_card_makes_changes_switches_and_deletes_an_automation(): void
    {
        $this->withExceptionHandling();

        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $empty = $this->automationsIn($chat->id);

        $this->assertSame([], $empty['items']);
        $this->assertTrue($empty['canChange']);
        $this->assertContains(SendMessage::KEY, array_column($this->choicesIn($chat->id)['actions'], 'value'));

        $sent = [
            'title' => 'Release watch',
            'limit' => 'hourly',
            'place' => $empty['place'],
            'trigger' => [
                'type' => 'time',
                'localTime' => now('Europe/Amsterdam')->addDay()->format('Y-m-d\TH:i'),
                'timezone' => 'Europe/Amsterdam',
            ],
            'action' => [
                'key' => SendMessage::KEY,
                'input' => ['text' => 'What is missing?'],
            ],
        ];

        $this->fromChat($chat->id)->post(self::creationAddress(), $sent)->assertSessionHasNoErrors();

        $made = $this->automationsIn($chat->id)['items'][0];

        $this->assertSame('Release watch', $made['title']);
        $this->assertSame('hourly', $made['limit']);
        $this->assertSame('What is missing?', $made['text']);
        $this->assertSame($sent['trigger']['localTime'], $made['trigger']['localTime']);
        $this->assertTrue($made['isOn']);
        $this->assertSame(1, $this->badgeIn($chat->id, AutomationsCard::class)['count']);

        $this->fromChat($chat->id)
            ->post($made['updateHref'], [
                ...$sent,
                'title' => 'Morning check',
                'limit' => 'daily',
                'version' => $made['version'],
            ])
            ->assertSessionHasNoErrors();

        $changed = $this->automationsIn($chat->id)['items'][0];

        $this->assertSame('Morning check', $changed['title']);
        $this->assertSame('daily', $changed['limit']);

        $this->fromChat($chat->id)
            ->post($made['updateHref'], [
                ...$sent,
                'title' => 'Too late',
                'version' => $made['version'],
            ])
            ->assertSessionHasErrors('form');

        $this->fromChat($chat->id)->post($changed['switch']['href'])->assertSessionHasNoErrors();

        $off = $this->automationsIn($chat->id)['items'][0];

        $this->assertFalse($off['isOn']);
        $this->assertSame('Morning check', $off['title']);

        $this->fromChat($chat->id)->post($off['delete']['href'])->assertRedirect(route('chats.show', $chat->id));

        $this->assertSame([], $this->automationsIn($chat->id)['items']);
    }

    public function test_the_card_builds_no_agent_that_only_its_form_offers(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $offered = $this->agentActor();
        $built = [];

        Agent::retrieved(static function (Agent $agent) use (&$built): void {
            $built[] = $agent->actor_id;
        });

        $this->automationsIn($chat->id);

        $this->assertNotContains($offered->actorId(), $built);

        $this->choicesIn($chat->id);

        $this->assertContains($offered->actorId(), $built);
    }

    public function test_the_card_makes_an_automation_that_waits_for_the_words_of_a_member(): void
    {
        $this->withExceptionHandling();

        $user = $this->actor();
        $chat = $this->inboxWith($user, $this->newActor());
        $card = $this->automationsIn($chat->id);

        $this->assertContains($user->actorId(), array_column($this->choicesIn($chat->id)['speakers'], 'value'));

        $sent = [
            'title' => 'Release watch',
            'place' => $card['place'],
            'trigger' => [
                'type' => 'said',
                'phrase' => 'blocked',
                'actorId' => $user->actorId(),
            ],
            'action' => [
                'key' => SendMessage::KEY,
                'input' => ['text' => 'What is missing?'],
            ],
        ];

        $this->fromChat($chat->id)->post(self::creationAddress(), $sent)->assertSessionHasNoErrors();

        $made = $this->automationsIn($chat->id)['items'][0];

        $this->assertSame('said', $made['trigger']['type']);
        $this->assertSame('blocked', $made['trigger']['phrase']);
        $this->assertSame($user->actorId(), $made['trigger']['actorId']);
        $this->assertStringContainsString($user->name(), $made['trigger']['line']);
        $this->assertNull($made['nextAt']);

        $this->fromChat($chat->id)->post($made['switch']['href'])->assertSessionHasNoErrors();

        $off = $this->automationsIn($chat->id)['items'][0];

        $this->assertFalse($off['isOn']);
        $this->assertNotNull($off['switch']);
    }

    public function test_an_automation_that_ran_shows_its_run_and_has_to_get_another_time_to_run_again(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());

        $this->saying('What is missing?', $chat->id);

        $this->runWhatIsDue();

        $shown = $this->automationsIn($chat->id)['items'][0];

        $this->assertSame(AutomationStatus::Done->label(), $shown['status']);
        $this->assertNull($shown['switch']);
        $this->assertGreaterThan(0, $shown['historyVersion']);

        $history = $this->getJson(route('automations.history', $shown['id']))->assertSuccessful();

        $history->assertJsonCount(1, 'runs')->assertJsonPath('runs.0.hasFailed', false);
        $this->assertStringContainsString('message=', $history->json('runs.0.href'));
        $this->assertSame(0, $this->badgeIn($chat->id, AutomationsCard::class)['count']);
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

    public function test_the_button_is_marked_while_one_failed_and_only_for_who_may_change_it(): void
    {
        $owner = $this->newActor();
        $maker = $this->actor();
        $chat = $this->inboxWith($owner, $maker);
        $automation = $this->saying('Hello', $chat->id);

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $maker->actorId(), InboxAccess::Read));
        $this->runWhatIsDue();

        $this->assertSame(AutomationStatus::NeedsYou, Automation::query()->findOrFail($automation->id)->status);

        $forReader = $this->badgeIn($chat->id, AutomationsCard::class);

        $this->assertFalse($forReader['needsViewer']);
        $this->assertFalse($this->automationsIn($chat->id)['canChange']);

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $maker->actorId(), InboxAccess::Full));

        $this->assertTrue($this->badgeIn($chat->id, AutomationsCard::class)['needsViewer']);
    }

    public function test_someone_removed_from_the_chat_cannot_read_its_automation_history(): void
    {
        $viewer = $this->actor();
        $chat = $this->inboxWith($viewer, $this->newActor());
        $automation = $this->saying('What is missing?', $chat->id);

        $this->dispatch(new RemoveInboxMemberCommand($chat->id, $viewer->actorId()));

        $this->withExceptionHandling()->getJson(route('automations.history', $automation->id))->assertNotFound();
    }

    public function test_who_may_only_read_a_chat_without_automations_has_no_button_and_cannot_make_one(): void
    {
        $reader = $this->actor();
        $chat = $this->inboxWith($this->newActor(), $reader);

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $reader->actorId(), InboxAccess::Read));

        $this->assertTrue($this->badgeIn($chat->id, AutomationsCard::class)['isHidden']);

        $address = self::creationAddress();

        $this->withExceptionHandling()->fromChat($chat->id)->post($address, [
            'title' => 'Release watch',
            'place' => RecordReference::to(Inbox::class, $chat->id)->toText(),
            'trigger' => [
                'type' => 'time',
                'localTime' => now()->addDay()->format('Y-m-d\TH:i'),
                'timezone' => 'UTC',
            ],
            'action' => [
                'key' => SendMessage::KEY,
                'input' => ['text' => 'Hello'],
            ],
        ])->assertNotFound();

        $this->assertDatabaseCount('automations', 0);
    }

    /**
     * What the open card shows.
     *
     * @return array<string, mixed>
     */
    private function automationsIn(string $chatId): array
    {
        return $this->cardIn($chatId, AutomationsCard::class)['automations'];
    }

    /**
     * What the form of the card lets someone choose from, as the browser reads it when the form opens.
     *
     * @return array<string, mixed>
     */
    private function choicesIn(string $chatId): array
    {
        $place = RecordReference::to(Inbox::class, $chatId)->toText();

        return $this->postJson(route('automation_choices.show'), ['place' => $place])->assertSuccessful()->json();
    }

    /**
     * A request sent from the page of the chat.
     */
    private function fromChat(string $chatId): static
    {
        return $this->from(route('chats.show', $chatId));
    }

    /**
     * The address that makes an automation at once.
     */
    private static function creationAddress(): string
    {
        return ReaderActionAddress::withoutRecord(CreateAutomationCommand::class);
    }
}
