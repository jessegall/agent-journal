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
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartedAgentTerminalPage::class)]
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
        $shown = $this->get(route('chats.subagents.terminal', [$chatId, $child->id]));
        $hostActor = RecordReference::toActor($host->actorId)->toText();

        $shown->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('childTab', 'terminal')
            ->has('childCommands', 1));

        $live = $shown->viewData('page')['liveProps']['childCommands'];

        $this->assertSame([".DriverRunEvent@{$hostActor}"], $live['listeners'][0]['events']);
    }
}
