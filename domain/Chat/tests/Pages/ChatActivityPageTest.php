<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Mcp\ToolLabelReader;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Inertia\Testing\AssertableInertia;

#[PageTest(ChatActivityPage::class)]
final class ChatActivityPageTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_the_activity_panel_lists_only_the_journals_tools_newest_first(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $this->useTool($runId, 'mcp__journal__tasks_create', ToolType::Journal, 'Fix the socket');
        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls');
        $this->useTool($runId, 'mcp__journal__memories_create', ToolType::Journal, 'The socket drops');

        $this->get(route('chats.activity', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/Chat')
            ->where('layout.panel.openKey', ChatActivityPage::key())
            ->has('items', 2)
            ->where('items.0.label', $this->domain(ToolLabelReader::class)->labelOf('mcp__journal__memories_create'))
            ->where('items.1.line', 'Fix the socket')
            ->where('items.1.icon', Icon::Records->value));
    }

    public function test_a_tool_shows_its_input_and_the_output_it_finished_with(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $this->finishTool($runId, 'toolu-1', ['title' => 'Fix'], ['number' => 7], 'mcp__journal__tasks_create', ToolType::Journal);

        $this->useTool($runId, 'mcp__journal__search', ToolType::Journal, 'socket');

        $input = json_encode(['title' => 'Fix'], JSON_PRETTY_PRINT);
        $output = json_encode(['number' => 7], JSON_PRETTY_PRINT);

        $this->get(route('chats.activity', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.0.output', null)
            ->where('items.1.input', $input)
            ->where('items.1.output', $output));
    }
}
