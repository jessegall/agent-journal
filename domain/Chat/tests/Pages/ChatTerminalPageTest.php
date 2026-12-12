<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ChatTerminalPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Inertia\Testing\AssertableInertia;

#[Tests(ChatTerminalPage::class)]
final class ChatTerminalPageTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_the_terminal_panel_lists_only_the_shell_commands_the_agent_ran(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);
        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls');
        $this->useTool($runId, 'Task', ToolType::Subagent, 'Read the tests');

        $this->get(route('chats.terminal', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.openPanelKey', ChatTerminalPage::key())
            ->has('items', 1)
            ->where('items.0.line', 'ls'));
    }
}
