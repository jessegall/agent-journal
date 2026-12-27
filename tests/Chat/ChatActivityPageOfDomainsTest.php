<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Drivers\Enums\ToolType;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatActivityPage::class)]
final class ChatActivityPageOfDomainsTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_the_activity_panel_lists_the_journal_tools_and_child_attempts_newest_first(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $this->useTool($runId, 'mcp__journal__tasks_create', ToolType::Journal, 'Fix the socket');
        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls');
        $this->useTool($runId, 'mcp__journal__memories_create', ToolType::Journal, 'The socket drops');
        $this->useTool($runId, 'Task', ToolType::Agent, 'Read the tests');

        $this->get(route('chats.activity', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/Chat')
            ->where('panel.openKey', ChildScreen::of(ChatActivityPage::class)->key)
            ->has('items', 3)
            ->where('items.0.line', 'Read the tests')
            ->where('items.1.label', $this->domain(ToolLabelReader::class)->labelOf('mcp__journal__memories_create'))
            ->where('items.2.line', 'Fix the socket')
            ->where('items.2.icon', Icon::Records->value));
    }

    public function test_a_journal_tool_shows_its_whole_input_and_output_like_any_other_tool(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $this->finishTool(
            $runId,
            'toolu-1',
            ['title' => 'Fix'],
            ['number' => 7],
            'mcp__journal__tasks_create',
            ToolType::Journal,
        );

        $this->useTool($runId, 'mcp__journal__search', ToolType::Journal, 'socket');

        $this->get(route('chats.activity', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.0.output', null)
            ->where('items.1.input', json_encode(['title' => 'Fix'], JSON_PRETTY_PRINT))
            ->where('items.1.output', json_encode(['number' => 7], JSON_PRETTY_PRINT)));
    }
}
