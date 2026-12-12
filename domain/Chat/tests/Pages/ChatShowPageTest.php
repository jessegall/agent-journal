<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Presence\Commands\UpdateActorPresence\UpdateActorPresenceCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\CreateShellSegments\CreateShellSegmentsCommand;
use App\Engine\Shell\Commands\UpdateShellSegment\UpdateShellSegmentCommand;
use App\Engine\Shell\Data\UpdateShellSegmentData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\Icon;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Chat\Support\ToolUseLabel;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\InboxesStore;
use Inertia\Testing\AssertableInertia;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Tests(ChatShowPage::class)]
final class ChatShowPageTest extends EngineTestCase
{
    public function test_messages_and_marks_show_in_the_order_they_happened(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);
        $this->domain(InboxesStore::class)->createMessage($actor, $chat->id, new CreateMessageData('Fix it'));
        $this->travel(1)->seconds();
        $this->dispatch(new CreateChatMarkCommand($actor->getKey(), $chat->id, new CreateChatMarkData(ChatMarkType::Working), None::create()));
        $this->travel(1)->seconds();
        $this->domain(InboxesStore::class)->createMessage($actor, $chat->id, new CreateMessageData('Done'));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/Chat')
            ->where('layout.currentKey', $chat->id)
            ->where('entries.0.text', 'Fix it')
            ->where('entries.0.isByViewer', true)
            ->where('entries.0.author.name', 'Tester')
            ->where('entries.1.type', 'mark')
            ->where('entries.1.icon', ChatMarkType::Working->icon()->value)
            ->where('entries.2.text', 'Done')
            ->where('agentBar.isWorking', true)
            ->has('agentBar.active'));
    }

    public function test_the_bar_offers_to_stop_the_agent_only_while_it_works(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);
        $runId = $this->dispatch(new CreateDriverRunCommand($actor->getKey(), "inbox:{$chat->id}", DriverRun::hashOf('token'), driver: StreamJsonDriver::class))->id;
        $idle = $this->get("/chats/{$chat->id}");
        $this->dispatch(new CreateChatMarkCommand($actor->getKey(), $chat->id, new CreateChatMarkData(ChatMarkType::Working), None::create()));
        $stopUrl = ChatStopData::ofRun($runId)->url;

        $idle->assertInertia(fn (AssertableInertia $page) => $page->where('agentBar.stop', null));
        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentBar.stop.url', $stopUrl));
    }

    public function test_the_bar_shows_an_agent_offline_until_it_gives_a_sign(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create()->id);
        $this->domain(AgentsStore::class)->create($participant, $this->accountId(), new CreateAgentData('Ada', driver: StreamJsonDriver::class, model: 'haiku', effort: 'low'));
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor, $participant]);
        $offline = $this->get("/chats/{$chat->id}");
        $this->dispatch(new UpdateActorPresenceCommand($participant->getKey()));

        $offline->assertInertia(fn (AssertableInertia $page) => $page->where('agentBar.active', 'Offline'));
        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('agentBar.active', 'Idle'));
    }

    public function test_your_message_is_read_once_every_different_member_reads_it(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $different = $actors->findOrFail($actors->create()->id);
        $inboxes = $this->domain(InboxesStore::class);
        $chat = $inboxes->create(new CreateInboxData('Talk'), [$actor, $different]);
        $message = $inboxes->createMessage($actor, $chat->id, new CreateMessageData('Hello'));
        $unread = $this->get("/chats/{$chat->id}");
        $inboxes->readMessage($different, $chat->id, $message->id);

        $unread->assertInertia(fn (AssertableInertia $page) => $page->where('entries.0.isRead', false));
        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('entries.0.isRead', true));
    }

    public function test_the_agent_menu_offers_its_providers_models_and_efforts(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create()->id);
        $this->domain(AgentsStore::class)->create($participant, $this->accountId(), new CreateAgentData('Ada', driver: StreamJsonDriver::class, model: 'haiku', effort: 'low'));
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor, $participant]);
        $modelCount = count(new ClaudeAccountProvider()->models());

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('agentBar.agent.settings', 2)
            ->has('agentBar.agent.settings.0.choices', $modelCount)
            ->where('agentBar.agent.settings.0.choices.1.label', 'haiku')
            ->where('agentBar.agent.settings.0.choices.1.isCurrent', true)
            ->where('agentBar.agent.settings.1.choices.0.isCurrent', false));
    }

    public function test_the_tabs_reload_when_a_message_in_any_chat_is_written_or_read(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);

        $page = $this->get("/chats/{$chat->id}")->viewData('page');
        $listeners = json_encode($page['liveProps']['layout'], JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('.MessageEvent', $listeners);
        $this->assertStringContainsString('.ChatEvent', $listeners);
    }

    public function test_the_conversation_reloads_when_any_message_is_written_or_read(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);

        $page = $this->get("/chats/{$chat->id}")->viewData('page');
        $listeners = json_encode($page['liveProps']['entries'], JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('.MessageEvent', $listeners);
        $this->assertStringContainsString('.ChatEvent', $listeners);
        $this->assertStringContainsString('.ProcessEvent', $listeners);
    }

    public function test_the_agents_activity_starts_empty_and_is_delivered_unthrottled_by_its_broadcast(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);

        $page = $this->get("/chats/{$chat->id}")->viewData('page');
        $listeners = json_encode($page['liveProps']['agentActivity'], JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('.ChatAgentActivityShown', $listeners);
        $this->assertSame([], $page['props']['agentActivity']);
        $this->assertSame(0, $page['liveProps']['agentActivity']['throttle']);
    }

    public function test_the_tabs_show_the_viewers_chats_oldest_first_so_a_new_chat_is_last(): void
    {
        $actor = $this->actor();
        $first = $this->domain(InboxesStore::class)->create(new CreateInboxData('First'), [$actor]);
        $this->travel(1)->seconds();
        $second = $this->domain(InboxesStore::class)->create(new CreateInboxData('Second'), [$actor]);

        $this->get("/chats/{$first->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.label', 'First')
            ->where('layout.tabs.1.key', $second->id)
            ->has('layout.panels', 4)
            ->where('layout.newChatHref', route('chats.new')));
    }

    public function test_a_chat_whose_tab_the_viewer_closed_leaves_the_tabs(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $kept = $inboxes->create(new CreateInboxData('Kept'), [$viewer]);
        $closed = $inboxes->create(new CreateInboxData('Closed'), [$viewer]);
        $this->domain(InboxesStore::class)->updateMember($viewer, $closed->id, new UpdateInboxMemberData(isHidden: true));

        $this->get("/chats/{$kept->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('layout.tabs', 1)
            ->where('layout.tabs.0.key', $kept->id)
            ->where('layout.tabs.0.closeUrl', route('chats.close', $kept->id)));
    }

    public function test_a_tool_mark_says_what_the_tool_did(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);

        foreach (['mcp__journal__memories_create', 'mcp__journal__search', 'Bash', 'Frobnicate'] as $tool) {
            $this->dispatch(new CreateChatMarkCommand($actor->getKey(), $chat->id, new CreateChatMarkData(ChatMarkType::Using, $tool), None::create()));
        }

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.0.text', ToolUseLabel::of('mcp__journal__memories_create'))
            ->where('entries.1.text', ToolUseLabel::of('mcp__journal__search'))
            ->where('entries.2.text', ToolUseLabel::of('Bash'))
            ->where('entries.3.text', ToolUseLabel::of('Frobnicate')));
    }

    public function test_a_shell_calls_mark_shows_each_segment_with_how_long_it_ran(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);
        $segments = [new WrappedSegmentData('01JSEGMENTAAAAAAAAAAAAAAAA', 'npm ci'), new WrappedSegmentData('01JSEGMENTBBBBBBBBBBBBBBBB', 'npm test')];
        $this->dispatch(new CreateShellSegmentsCommand($actor->getKey(), 'toolu_9', 'npm test', 'npm test', $segments));
        $this->dispatch(new UpdateShellSegmentCommand('01JSEGMENTAAAAAAAAAAAAAAAA', new UpdateShellSegmentData(ShellSegmentSignal::Started, 10.0)));
        $this->dispatch(new UpdateShellSegmentCommand('01JSEGMENTAAAAAAAAAAAAAAAA', new UpdateShellSegmentData(ShellSegmentSignal::Stopped, 12.5, 0)));
        $this->dispatch(new UpdateShellSegmentCommand('01JSEGMENTBBBBBBBBBBBBBBBB', new UpdateShellSegmentData(ShellSegmentSignal::Started, 12.5)));
        $this->dispatch(new CreateChatMarkCommand($actor->getKey(), $chat->id, new CreateChatMarkData(ChatMarkType::Using, 'Bash'), new Some('toolu_9')));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.0.segments.0.milliseconds', 2500)
            ->where('entries.0.segments.0.isRunning', false)
            ->where('entries.0.segments.1.isRunning', true)
            ->where('entries.0.segments.1.milliseconds', null));
    }

    public function test_a_tab_counts_the_messages_the_viewer_has_not_read(): void
    {
        $different = $this->actor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $chat = $inboxes->create(new CreateInboxData('Talk'), [$different, $viewer]);
        $inboxes->createMessage($different, $chat->id, new CreateMessageData('One'));
        $inboxes->createMessage($different, $chat->id, new CreateMessageData('Two'));
        $inboxes->createMessage($viewer, $chat->id, new CreateMessageData('Mine'));
        $this->travel(1)->seconds();
        $quiet = $inboxes->create(new CreateInboxData('Quiet'), [$viewer]);

        $this->get("/chats/{$quiet->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.key', $chat->id)
            ->where('layout.tabs.0.count', 2)
            ->where('layout.tabs.1.count', null));
    }

    public function test_a_tool_shows_its_input_and_the_output_it_finished_with(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);
        $runId = $this->dispatch(new CreateDriverRunCommand($actor->getKey(), "inbox:{$chat->id}", DriverRun::hashOf('token'), driver: StreamJsonDriver::class))->id;
        $this->finishTool($runId, 'toolu-1', ['command' => 'ls'], ['stdout' => 'a.txt']);
        $this->useTool($runId, 'Read', ToolType::Read, 'a.txt');
        $input = json_encode(['command' => 'ls'], JSON_PRETTY_PRINT);
        $output = json_encode(['stdout' => 'a.txt'], JSON_PRETTY_PRINT);

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('activity', fn (AssertableInertia $reload) => $reload
                ->where('activity.0.output', null)
                ->where('activity.1.input', $input)
                ->where('activity.1.output', $output)));
    }

    public function test_the_panels_list_the_tools_subagents_and_commands_only_when_requested_for(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);
        $runId = $this->dispatch(new CreateDriverRunCommand($actor->getKey(), "inbox:{$chat->id}", DriverRun::hashOf('token'), driver: StreamJsonDriver::class))->id;
        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls');
        $this->useTool($runId, 'Task', ToolType::Subagent, 'Read the tests');

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('activity')
            ->missing('subagents')
            ->missing('terminal')
            ->reloadOnly('activity', fn (AssertableInertia $reload) => $reload
                ->where('activity.0.label', ToolUseLabel::of('Task'))
                ->where('activity.1.line', 'ls')
                ->where('activity.1.icon', Icon::Terminal->value))
            ->reloadOnly('subagents', fn (AssertableInertia $reload) => $reload
                ->has('subagents', 1)
                ->where('subagents.0.line', 'Read the tests'))
            ->reloadOnly('terminal', fn (AssertableInertia $reload) => $reload
                ->has('terminal', 1)
                ->where('terminal.0.line', 'ls')));
    }

    public function test_the_file_edits_panel_lists_each_changed_file_with_its_lines_only_when_requested_for(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);
        $runId = $this->dispatch(new CreateDriverRunCommand($actor->getKey(), "inbox:{$chat->id}", DriverRun::hashOf('token'), StreamJsonDriver::class))->id;
        $items = [
            new FileChangeEntryData(FileChangeEntryData::KEPT, 'kept'),
            new FileChangeEntryData(FileChangeEntryData::REMOVED, 'old line'),
            new FileChangeEntryData(FileChangeEntryData::ADDED, 'new line'),
        ];
        $changes = [new FileChangeData('notes.md', FileChangeType::Update, 1, 1, $items)];
        $this->dispatch(new RecordFileChangesCommand($runId, new RecordFileChangesData($changes)));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('edits')
            ->reloadOnly('edits', fn (AssertableInertia $reload) => $reload
                ->has('edits', 1)
                ->where('edits.0.change.path', 'notes.md')
                ->where('edits.0.change.added', 1)
                ->where('edits.0.change.removed', 1)
                ->where('edits.0.change.entries.1.type', FileChangeEntryData::REMOVED)));
    }

    /**
     * Records that the run's program asked to use a tool.
     */
    private function useTool(string $runId, string $toolName, ToolType $type, string $detail): void
    {
        $call = new HookCall('PreToolUse', $toolName, None::create(), [], $type, Option::fromValue($detail));

        $this->dispatch(new RecordHookCallCommand($runId, $call));
    }

    /**
     * Records a tool request and the call made as it finished, both under the tool call's id.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $response
     */
    private function finishTool(string $runId, string $toolCallId, array $input, array $response): void
    {
        $requestPayload = ['tool_use_id' => $toolCallId, 'tool_input' => $input];
        $finishPayload = ['tool_use_id' => $toolCallId, 'tool_response' => $response];
        $requestCall = new HookCall('PreToolUse', 'Bash', None::create(), $requestPayload, ToolType::Shell, None::create());
        $finishCall = new HookCall('PostToolUse', 'Bash', None::create(), $finishPayload, ToolType::Shell, None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $requestCall));
        $this->dispatch(new RecordHookCallCommand($runId, $finishCall));
    }
}
