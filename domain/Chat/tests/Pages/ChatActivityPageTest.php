<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Mcp\Events\ToolRefused;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatActivityPage::class)]
final class ChatActivityPageTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_the_activity_panel_lists_the_journal_tools_and_subagent_attempts_newest_first(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $this->useTool($runId, 'mcp__journal__tasks_create', ToolType::Journal, 'Fix the socket');
        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls');
        $this->useTool($runId, 'mcp__journal__memories_create', ToolType::Journal, 'The socket drops');
        $this->useTool($runId, 'Task', ToolType::Subagent, 'Read the tests');

        $this->get(route('chats.activity', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/Chat')
            ->where('layout.panel.openKey', ChildScreen::of(ChatActivityPage::class)->key)
            ->has('items', 3)
            ->where('items.0.line', 'Read the tests')
            ->where('items.1.label', $this->domain(ToolLabelReader::class)->labelOf('mcp__journal__memories_create'))
            ->where('items.2.line', 'Fix the socket')
            ->where('items.2.icon', Icon::Records->value));
    }

    public function test_a_journal_tool_shows_its_whole_input_and_output_like_any_other_tool(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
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

    public function test_a_journal_tool_that_refused_its_call_shows_as_refused_with_its_reason(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);
        $reason = 'tasks-refused';
        $origin = new RunOrigin($runId, $actor->actorId(), InboxSubject::of($chat->id));

        $this->useTool($runId, 'mcp__journal__tasks_create', ToolType::Journal, 'Fix the socket');

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused('tasks_create', $origin, $reason));

        $this->get(route('chats.activity', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.0.refusal', $reason));
    }
}
