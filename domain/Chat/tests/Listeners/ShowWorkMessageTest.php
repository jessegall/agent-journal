<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use App\Http\Live\RecordsChanged;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Support\SafeMarkdown;
use App\Mcp\JournalServer;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Listeners\ShowWorkMessage;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Commands\RecordWorkMessage\RecordWorkMessageCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Dto\WorkWords;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\Http\Menus\StartedAgentMenu;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShowWorkMessage::class)]
final class ShowWorkMessageTest extends EngineTestCase
{
    use OpensCards;
    use SeedsAccounts;
    use SeedsInbox;

    private AgentResource $parent;

    private AgentResource $child;

    private string $chatId;

    private string $workId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');

        $this->parent = $this->agentOn($accountId);
        $this->child = $this->agentOn($accountId);

        $this->chatId = $this->openInbox('Bike shop', [$user, $this->parent])->id;
        $this->workId = $this->openInbox('Texts', [$this->parent, $this->child])->id;

        $data = AssignmentReceiptData::new(InboxSubject::of($this->chatId), hash('sha256', 'a'), hash('sha256', 'b'));

        $assign = new AssignAgentCommand(
            $this->parent->id,
            $this->child->id,
            $this->workId,
            'Write the texts.',
            $data,
        );

        $this->asActor($this->parent, fn (): mixed => $this->dispatch($assign));
    }

    public function test_the_job_the_messages_and_the_report_stand_in_the_chat_in_their_order(): void
    {
        $this->write($this->parent, 'Start with German.');
        $this->write($this->child, 'All **five** are ready.');

        $job = route('chats.subagents.show', [$this->chatId, $this->child->id], absolute: false);

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.text', 'Write the texts.')
            ->where('entries.items.0.message.type', 'job')
            ->where('entries.items.0.message.agentId', $this->child->id)
            ->where('entries.items.0.message.state.status', WorkStatus::Finished->value)
            ->where('entries.items.1.message.state', null)
            ->where('entries.items.0.href', $job)
            ->where('entries.items.1.message.isByAssignee', false)
            ->where('entries.items.1.href', fn (string $href): bool => $href === route('chats.subagents.chat', [
                $this->chatId,
                $this->child->id,
                'at' => $page->toArray()['props']['entries']['items'][1]['id'],
            ], absolute: false))
            ->where('entries.items.2.message.type', 'report')
            ->where('entries.items.2.author.name', $this->child->name)
            ->where(
                'entries.items.2.html',
                str_contains(?, '<strong>five</strong>'),
            )
            ->where('childStates.0.agentId', $this->child->id)
            ->where('childStates.0.status', WorkStatus::Finished->value));

        $this->assertFalse(ChatMark::query()->messageBoxes()->exists());
    }

    public function test_a_child_that_ran_and_wrote_nothing_is_no_longer_about_to_start(): void
    {
        $status = fn (): string => $this->get("/chats/{$this->chatId}")->inertiaProps('childStates.0.status');

        $this->assertSame(WorkStatus::Starting->value, $status());

        $this->travel(1)->minutes();

        $driver = AppServerDriver::class;
        $token = DriverRun::hashOf('child');
        $open = new CreateDriverRunCommand($this->child->actorId, $this->workId, $token, $driver, DriverRunType::Turn);

        $this->dispatch(new EndDriverRunCommand($this->dispatch($open)->id));

        $this->assertSame(WorkStatus::Stopped->value, $status());

        [$listed] = $this->cardIn($this->chatId, StartedAgentsCard::class)['items']['items'];

        $this->assertSame(WorkStatus::Stopped->value, $listed['group']['key']);
        $this->assertFalse($listed['group']['isFolded']);
        $this->assertTrue($listed['hasEnded']);
    }

    public function test_a_request_for_an_answer_is_shown_on_the_report_and_its_history(): void
    {
        $this->asActor($this->child, function (): void {
            JournalServer::tool(CreateMessageTool::class, [
                'to' => $this->workId,
                'body' => 'The texts are ready. Which should ship first?',
                'requestsAnswer' => true,
            ])->assertHasNoErrors();
        });

        $detail = route('chats.subagents.chat', [$this->chatId, $this->child->id]);

        $this->get($detail)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.requestsAnswer', false)
            ->where('entries.items.1.requestsAnswer', true)
            ->where('childMessages.1.requestsAnswer', true));
    }

    public function test_an_end_without_a_report_shows_only_at_the_start_of_the_child(): void
    {
        $words = WorkWords::ending(None::create());

        $this->dispatch(new RecordWorkMessageCommand($this->child->id, $words, InboxSubject::of($this->chatId)));

        $this->get("/chats/{$this->chatId}")->assertInertia(
            fn (AssertableInertia $page) => $page->has('entries.items', 1),
        );
    }

    public function test_the_chat_shows_who_the_child_is_waiting_for(): void
    {
        $this->sendChildQuestion();

        $this->get(route('chats.show', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('childStates.0.status', WorkStatus::Waiting->value)
            ->where('childStates.0.label', $this->waitLabel())
            ->where('cardBadges.subagents.count', 1)
            ->where('cardBadges.subagents.needsViewer', true));
    }

    public function test_the_chat_reads_the_state_again_once_the_child_waits(): void
    {
        $page = $this->get(route('chats.show', $this->chatId))->viewData('page');

        Event::fake([RecordsChanged::class]);

        $this->sendChildQuestion();

        $signal = 'StartedAgentWorkEvent@'.InboxSubject::of($this->chatId);
        $viewerId = $this->current()->actor()->actorId();

        foreach (['childStates', 'cardBadges'] as $name) {
            $this->assertContains('.'.$signal, $page['liveProps'][$name]['listeners'][0]['events']);
        }

        Event::assertDispatched(
            RecordsChanged::class,
            static fn (RecordsChanged $change): bool => $change->group === $signal
                && in_array($viewerId, $change->userIds, true),
        );
    }

    public function test_the_card_shows_that_the_child_is_waiting_for_its_viewer(): void
    {
        $this->sendChildQuestion();

        $item = $this->cardIn($this->chatId, StartedAgentsCard::class)['items']['items'][0];

        $this->assertSame(__('chat.pages.started_agents.needs_you'), $item['line']);
        $this->assertSame(IconStatus::Waiting->value, $item['iconStatus']);
    }

    public function test_the_view_of_the_child_shows_who_it_is_waiting_for(): void
    {
        $this->sendChildQuestion();

        $this->get(route('chats.subagents.show', [$this->chatId, $this->child->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('child.reader.state.label', $this->waitLabel())
                ->where('child.reader.state.tone', StateTone::Warn->value));
    }

    public function test_the_view_of_a_child_dismisses_it_from_the_lists(): void
    {
        $detail = route('chats.subagents.show', [$this->chatId, $this->child->id]);

        $action = ReaderActionAddress::of(DismissAgentCommand::class, $this->child->id, [
            'notice' => __('agents.started_agent_menu.dismissed', ['name' => $this->child->name]),
        ]);

        $this->write($this->child, 'All five are ready.');

        $this->get($detail)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('child.reader.contextMenu.mark', StartedAgentMenu::KEY.'/'.$this->child->id));

        $this->assertContains($action, data_get($this->menuItems(), '*.action.page.href'));

        $this->from($detail)->post($action)->assertRedirect($detail);

        $this->assertTrue(Agent::query()->findOrFail($this->child->id)->is_dismissed);
    }

    public function test_the_menu_says_what_keeps_a_child_and_only_a_user_can_force_the_clean_up(): void
    {
        $user = $this->current()->actor();

        Agent::query()->whereKey($this->child->id)->update(['owner_actor_id' => $user->actorId()]);

        $byLabel = array_column(data_get($this->menuItems(), '*.action.page'), null, 'label');

        $cleanUp = $byLabel[__('agents.started_agent_menu.clean_up')];

        $this->assertSame(__('agents.clean_up.at_work'), $cleanUp['disabledReason']);

        $force = $byLabel[__('agents.started_agent_menu.force_clean_up')];

        $this->assertSame(__('agents.clean_up.at_work'), $force['confirmLine']);
        $this->assertTrue($force['isDangerous']);

        $this->write($this->child, 'All five are ready.');

        $labels = data_get($this->menuItems(), '*.action.page.label');

        $this->assertContains(__('agents.started_agent_menu.clean_up'), $labels);
        $this->assertNotContains(__('agents.started_agent_menu.force_clean_up'), $labels);
    }

    public function test_a_dismissed_child_is_not_on_the_card(): void
    {
        $this->dismissChild();

        $this->assertSame([], $this->cardIn($this->chatId, StartedAgentsCard::class)['items']['items']);
    }

    public function test_a_dismissed_child_keeps_its_messages_in_the_chat(): void
    {
        $this->dismissChild();

        $this->get(route('chats.show', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('childStates.0.isDismissed', true)
            ->where('entries.items.1.message.type', 'report'));
    }

    public function test_a_dismissed_child_keeps_its_view(): void
    {
        $this->dismissChild();

        $this->get(route('chats.subagents.overview', [$this->chatId, $this->child->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('childOverview.reportHtml', SafeMarkdown::htmlOf('All five are ready.')));
    }

    public function test_a_child_of_a_child_is_on_the_card_of_the_chat_and_not_in_its_messages(): void
    {
        $marks = ChatMark::query()->count();
        $grandchild = $this->childOfChild();

        $this->assertSame($marks, ChatMark::query()->count());

        $listed = $this->cardIn($this->chatId, StartedAgentsCard::class)['items']['items'];

        $this->assertEqualsCanonicalizing([$this->child->id, $grandchild->id], array_column($listed, 'key'));
    }

    public function test_a_child_of_a_child_counts_on_the_card_of_the_chat(): void
    {
        $this->childOfChild();

        $this->assertSame(2, $this->badgeIn($this->chatId, StartedAgentsCard::class)['count']);
    }

    public function test_a_child_of_a_child_opens_beside_the_chat(): void
    {
        $grandchild = $this->childOfChild();

        $this->get(route('chats.subagents.show', [$this->chatId, $grandchild->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('child.key', $grandchild->id));
    }

    /**
     * Sends a question of the child agent to the user and ends its turn.
     */
    private function sendChildQuestion(): void
    {
        $token = DriverRun::hashOf('asking-child');
        $open = new CreateDriverRunCommand($this->child->actorId, $this->workId, $token, AppServerDriver::class);
        $run = $this->dispatch($open);

        $this->app->make(CurrentRun::class)->enter($run);

        $question = CreateQuestionData::new('Which language comes first?', 'We can start with German or Dutch.');

        $this->asActor($this->child, fn () => $this->dispatch(new CreateQuestionCommand($question)));

        $this->dispatch(new EndDriverRunCommand($run->id));
    }

    /**
     * What the menu of the child agent offers the user.
     *
     * @return list<array<string, mixed>>
     */
    private function menuItems(): array
    {
        $request = new MenuRequest(StartedAgentMenu::KEY, $this->child->id, $this->current()->actor());

        return $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'][0]['items'];
    }

    /**
     * How a child agent that waits for the user is named.
     */
    private function waitLabel(): string
    {
        return __('agents.work_status.wait.agent', ['name' => $this->current()->actor()->name()]);
    }

    /**
     * Has the child agent write its report, and dismisses it.
     */
    private function dismissChild(): void
    {
        $this->write($this->child, 'All five are ready.');

        $this->dispatch(new DismissAgentCommand($this->child->id));
    }

    /**
     * A new agent the child agent started for a part of its own work.
     */
    private function childOfChild(): AgentResource
    {
        $grandchild = $this->agentOn($this->codexAccount('Other'));
        $inbox = $this->openInbox('Deep', [$this->child, $grandchild]);
        $data = AssignmentReceiptData::new(InboxSubject::of($this->workId), hash('sha256', 'c'), hash('sha256', 'd'));
        $assign = new AssignAgentCommand($this->child->id, $grandchild->id, $inbox->id, 'Read.', $data);

        $this->asActor($this->child, fn (): mixed => $this->dispatch($assign));

        return $grandchild;
    }

    /**
     * @return void
     */
    private function write(Actor $writer, string $text): void
    {
        $this->travel(1)->seconds();

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->send($this->workId, $text));
    }
}
