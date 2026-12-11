<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\Icon;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\InboxesStore;
use Inertia\Testing\AssertableInertia;
use PhpOption\None;
use PhpOption\Option;

#[Tests(ChatShowPage::class)]
final class ChatShowPageTest extends EngineTestCase
{
    public function test_messages_and_marks_show_in_the_order_they_happened(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create($actor, new CreateInboxData('Talk'), [$actor]);
        $this->domain(InboxesStore::class)->createMessage($actor, $chat->id, new CreateMessageData('Fix it'));
        $this->travel(1)->seconds();
        $this->domain(ChatStore::class)->createMark($actor, new CreateChatMarkData($chat->id, ChatMarkType::Working));
        $this->travel(1)->seconds();
        $this->domain(InboxesStore::class)->createMessage($actor, $chat->id, new CreateMessageData('Done'));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/Chat')
            ->where('layout.currentKey', $chat->id)
            ->where('entries.0.text', 'Fix it')
            ->where('entries.0.isOwn', true)
            ->where('entries.0.author.name', 'Tester')
            ->where('entries.1.type', 'mark')
            ->where('entries.1.icon', ChatMarkType::Working->icon()->value)
            ->where('entries.2.text', 'Done')
            ->where('agentBar.isWorking', true)
            ->has('agentBar.doing'));
    }

    public function test_the_tabs_show_every_chat_of_the_viewer_the_newest_first(): void
    {
        $actor = $this->actor();
        $first = $this->domain(InboxesStore::class)->create($actor, new CreateInboxData('First'), [$actor]);
        $this->travel(1)->seconds();
        $second = $this->domain(InboxesStore::class)->create($actor, new CreateInboxData('Second'), [$actor]);

        $this->get("/chats/{$first->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.key', $second->id)
            ->where('layout.tabs.1.label', 'First')
            ->has('layout.panels', 2)
            ->where('layout.newChatHref', route('chats.new')));
    }

    public function test_a_tab_counts_the_messages_the_viewer_has_not_read(): void
    {
        $other = $this->actor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $chat = $inboxes->create($other, new CreateInboxData('Talk'), [$other, $viewer]);
        $inboxes->createMessage($other, $chat->id, new CreateMessageData('One'));
        $inboxes->createMessage($other, $chat->id, new CreateMessageData('Two'));
        $inboxes->createMessage($viewer, $chat->id, new CreateMessageData('Mine'));
        $quiet = $inboxes->create($viewer, new CreateInboxData('Quiet'), [$viewer]);

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.key', $quiet->id)
            ->where('layout.tabs.0.count', null)
            ->where('layout.tabs.1.count', 2));
    }

    public function test_the_panels_list_the_tools_and_subagents_only_when_asked_for(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create($actor, new CreateInboxData('Talk'), [$actor]);
        $runId = $this->dispatch(new CreateDriverRunCommand($actor->getKey(), "inbox:{$chat->id}", DriverRun::hashOf('token')))->id;
        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls');
        $this->useTool($runId, 'Task', ToolType::Subagent, 'Read the tests');

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('activity')
            ->missing('subagents')
            ->reloadOnly('activity', fn (AssertableInertia $reload) => $reload
                ->where('activity.0.label', 'Task')
                ->where('activity.1.line', 'ls')
                ->where('activity.1.icon', Icon::Terminal->value))
            ->reloadOnly('subagents', fn (AssertableInertia $reload) => $reload
                ->has('subagents', 1)
                ->where('subagents.0.line', 'Read the tests')));
    }

    /**
     * Records that the run's program asked to use a tool.
     */
    private function useTool(string $runId, string $toolName, ToolType $type, string $detail): void
    {
        $call = new HookCall('PreToolUse', $toolName, None::create(), [], $type, Option::fromValue($detail));

        $this->dispatch(new RecordHookCallCommand($this->actor()->getKey(), $runId, $call));
    }
}
