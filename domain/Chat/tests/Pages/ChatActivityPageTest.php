<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\Icon;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Support\ToolUseLabel;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Inertia\Testing\AssertableInertia;

#[Tests(ChatActivityPage::class)]
final class ChatActivityPageTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_the_activity_panel_lists_every_tool_the_agent_used_newest_first(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);
        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls');
        $this->useTool($runId, 'Task', ToolType::Subagent, 'Read the tests');

        $this->get(route('chats.activity', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/Chat')
            ->where('layout.openPanelKey', ChatActivityPage::key())
            ->where('items.0.label', ToolUseLabel::of('Task'))
            ->where('items.1.line', 'ls')
            ->where('items.1.icon', Icon::Terminal->value));
    }

    public function test_a_tool_shows_its_input_and_the_output_it_finished_with(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);
        $this->finishTool($runId, 'toolu-1', ['command' => 'ls'], ['stdout' => 'a.txt']);
        $this->useTool($runId, 'Read', ToolType::Read, 'a.txt');
        $input = json_encode(['command' => 'ls'], JSON_PRETTY_PRINT);
        $output = json_encode(['stdout' => 'a.txt'], JSON_PRETTY_PRINT);

        $this->get(route('chats.activity', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.0.output', null)
            ->where('items.1.input', $input)
            ->where('items.1.output', $output));
    }
}
