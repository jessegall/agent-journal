<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Records\RecordReference;
use Domain\Chat\Http\Pages\StartedAgentTerminalPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(StartedAgentTerminalPage::class)]
final class StartedAgentTerminalPageTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_it_shows_its_commands_and_loads_them_again_only_for_its_tools(): void
    {
        $host = $this->host();
        $chatId = $this->inboxWith($this->actor(), $host)->id;
        $runId = $this->startChatRun($host, $chatId, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'subagent start');

        $this->play($runId, 'claude', 'shell command', changes: ['agent_id' => 'agent-redacted']);

        $child = $this->newestChildIn($chatId);
        $page = $this->get(route('chats.subagents.terminal', [$chatId, $child->id]))->assertOk()->viewData('page');
        $hostActor = RecordReference::toActor($host->actorId)->toText();

        $this->assertCount(1, $page['props']['childCommands']);
        $this->assertSame([".DriverRunEvent@{$hostActor}"], $page['liveProps']['childCommands']['listeners'][0]['events']);
    }
}
