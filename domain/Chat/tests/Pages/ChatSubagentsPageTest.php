<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ChatSubagentsPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Inertia\Testing\AssertableInertia;

#[PageTest(ChatSubagentsPage::class)]
final class ChatSubagentsPageTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_the_subagents_panel_lists_only_the_subagents_the_agent_started(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);

        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls');
        $this->useTool($runId, 'Task', ToolType::Subagent, 'Read the tests');

        $this->get(route('chats.subagents', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.panel.openKey', ChatSubagentsPage::key())
            ->has('items', 1)
            ->where('items.0.line', 'Read the tests'));
    }
}
