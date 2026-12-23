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
use App\Http\Support\SafeMarkdown;
use App\Mcp\JournalServer;
use Domain\Chat\Http\Cards\SubagentsCard;
use Domain\Chat\Listeners\ShowSubagentMessage;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Commands\DismissSubagent\DismissSubagentCommand;
use Domain\Core\Agents\Commands\RecordSubagentMessage\RecordSubagentMessageCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShowSubagentMessage::class)]
final class ShowSubagentMessageTest extends EngineTestCase
{
    use OpensCards;
    use SeedsAccounts;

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

        $inboxes = $this->domain(InboxesApi::class);

        $this->chatId = $inboxes->create(label: 'Bike shop', members: [$user, $this->parent])->id;
        $this->workId = $inboxes->create(label: 'Texts', members: [$this->parent, $this->child])->id;

        $data = AssignmentReceiptData::new(InboxSubject::of($this->chatId), hash('sha256', 'a'), hash('sha256', 'b'));
        $assign = new AssignSubagentCommand($this->parent->id, $this->child->id, $this->workId, 'Write the texts.', $data);

        $this->asActor($this->parent, fn (): mixed => $this->dispatch($assign));
    }

    public function test_the_job_the_messages_and_the_report_stand_in_the_chat_in_their_order(): void
    {
        $this->write($this->parent, 'Start with German.');
        $this->write($this->child, 'All **five** are ready.');

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.text', 'Write the texts.')
            ->where('entries.items.0.subagentMessage.type', 'job')
            ->where('entries.items.0.subagentMessage.agentId', $this->child->id)
            ->where('entries.items.0.subagentMessage.state.status', SubagentStatus::Finished->value)
            ->where('entries.items.1.subagentMessage.state', null)
            ->where('entries.items.0.href', route('chats.subagents.show', [$this->chatId, $this->child->id]))
            ->where('entries.items.1.subagentMessage.isBySubagent', false)
            ->where('entries.items.1.href', fn (string $href): bool => $href === route('chats.subagents.chat', [
                $this->chatId,
                $this->child->id,
                'at' => $page->toArray()['props']['entries']['items'][1]['id'],
            ]))
            ->where('entries.items.2.subagentMessage.type', 'report')
            ->where('entries.items.2.author.name', $this->child->name)
            ->where('entries.items.2.html', static fn (string $html): bool => str_contains($html, '<strong>five</strong>'))
            ->where('subagentStates.0.agentId', $this->child->id)
            ->where('subagentStates.0.status', SubagentStatus::Finished->value));

        $this->assertFalse(ChatMark::query()->messageBoxes()->exists());
    }

    public function test_a_subagent_that_ran_and_wrote_nothing_is_no_longer_about_to_start(): void
    {
        $status = fn (): string => $this->get("/chats/{$this->chatId}")->inertiaProps('subagentStates.0.status');

        $this->assertSame(SubagentStatus::Starting->value, $status());

        $this->travel(1)->minutes();

        $driver = AppServerDriver::class;
        $token = DriverRun::hashOf('child');
        $open = new CreateDriverRunCommand($this->child->actorId, $this->workId, $token, $driver, DriverRunType::Turn);

        $this->dispatch(new EndDriverRunCommand($this->dispatch($open)->id));

        $this->assertSame(SubagentStatus::Stopped->value, $status());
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
            ->where('subagentMessages.1.requestsAnswer', true));
    }

    public function test_an_end_without_a_report_shows_only_at_the_start_of_the_subagent(): void
    {
        $words = SubagentWords::ending(None::create());

        $this->dispatch(new RecordSubagentMessageCommand($this->child->id, $words, InboxSubject::of($this->chatId)));

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page->has('entries.items', 1));
    }

    public function test_all_three_views_show_who_the_subagent_is_waiting_for(): void
    {
        $user = $this->current()->actor();
        $uri = route('chats.show', $this->chatId);
        $liveProps = $this->get($uri)->viewData('page')['liveProps'];
        Event::fake([RecordsChanged::class]);
        $token = DriverRun::hashOf('asking-child');
        $run = $this->dispatch(
            new CreateDriverRunCommand($this->child->actorId, $this->workId, $token, AppServerDriver::class),
        );
        $this->app->make(CurrentRun::class)->enter($run);
        $question = CreateQuestionData::new('Which language comes first?', 'We can start with German or Dutch.');
        $this->asActor($this->child, fn () => $this->dispatch(new CreateQuestionCommand($question)));
        Event::fake([RecordsChanged::class]);
        $this->dispatch(new EndDriverRunCommand($run->id));
        $label = __('agents.subagent_status.wait.agent', ['name' => $user->name()]);
        $subject = InboxSubject::of($this->chatId);
        $signal = "SubagentWorkEvent@{$subject}";

        foreach (['subagentStates', 'cardBadges'] as $name) {
            $this->assertContains('.'.$signal, $liveProps[$name]['listeners'][0]['events']);
        }

        $viewerId = $user->actorId();
        Event::assertDispatched(
            RecordsChanged::class,
            static fn (RecordsChanged $change): bool => $change->group === $signal && in_array($viewerId, $change->userIds, true),
        );
        $this->get($uri)->assertInertia(static fn (AssertableInertia $page) => $page->reloadOnly(
            ['subagentStates', 'cardBadges'],
            static fn (AssertableInertia $updated) => $updated
                ->where('subagentStates.0.status', SubagentStatus::Waiting->value)
                ->where('subagentStates.0.label', $label)
                ->where('cardBadges.subagents.count', 1)
                ->where('cardBadges.subagents.needsViewer', true),
        ));

        $item = $this->cardIn($this->chatId, SubagentsCard::class)['items']['items'][0];
        $this->assertSame(__('chat.pages.subagents.needs_you'), $item['line']);
        $this->assertSame(IconStatus::Waiting->value, $item['iconStatus']);
        $this->get(route('chats.subagents.show', [$this->chatId, $this->child->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('subagent.reader.state.label', $label)
                ->where('subagent.reader.state.tone', StateTone::Warn->value));
    }

    public function test_dismissal_hides_the_subagent_in_the_lists_and_keeps_its_view_and_messages(): void
    {
        $this->write($this->child, 'All five are ready.');
        $detail = route('chats.subagents.show', [$this->chatId, $this->child->id]);
        $action = ReaderActionAddress::of(DismissSubagentCommand::class, $this->child->id, [
            'notice' => __('agents.subagent_menu.dismissed', ['name' => $this->child->name]),
        ]);

        $this->get($detail)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.reader.menu.groups.0.items.1.action.page.href', $action));

        $this->from($detail)->post($action)->assertRedirect($detail);

        $this->assertSame([], $this->cardIn($this->chatId, SubagentsCard::class)['items']['items']);

        $this->get(route('chats.show', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagentStates.0.isDismissed', true)
            ->where('entries.items.1.subagentMessage.type', 'report'));

        $this->get(route('chats.subagents.overview', [$this->chatId, $this->child->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('subagentOverview.reportHtml', SafeMarkdown::htmlOf('All five are ready.')));
    }

    public function test_a_subagent_of_a_subagent_shows_on_the_card_of_the_chat_and_nowhere_in_it(): void
    {
        $lonely = $this->agentOn($this->codexAccount('Other'));
        $marks = ChatMark::query()->count();
        $assign = new AssignSubagentCommand(
            $this->child->id,
            $lonely->id,
            $this->domain(InboxesApi::class)->create(label: 'Deep', members: [$this->child, $lonely])->id,
            'Read.',
            AssignmentReceiptData::new(InboxSubject::of($this->workId), hash('sha256', 'c'), hash('sha256', 'd')),
        );

        $this->asActor($this->child, fn (): mixed => $this->dispatch($assign));

        $this->assertSame($marks, ChatMark::query()->count());

        $listed = $this->cardIn($this->chatId, SubagentsCard::class)['items']['items'];

        $this->assertEqualsCanonicalizing([$this->child->id, $lonely->id], array_column($listed, 'key'));
        $this->assertSame(2, $this->badgeIn($this->chatId, SubagentsCard::class)['count']);

        $this->get(route('chats.subagents.show', [$this->chatId, $lonely->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('subagent.key', $lonely->id));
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
