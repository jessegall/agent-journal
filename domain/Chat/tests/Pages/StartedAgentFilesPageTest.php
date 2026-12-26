<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Records\RecordReference;
use Domain\Chat\Http\Pages\StartedAgentFilesPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(StartedAgentFilesPage::class)]
final class StartedAgentFilesPageTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_it_shows_its_changed_files_and_loads_them_again_only_for_its_tools(): void
    {
        $host = $this->host();
        $chatId = $this->inboxWith($this->actor(), $host)->id;
        $runId = $this->startChatRun($host, $chatId, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'subagent start');

        $this->writeFile($runId, self::RUN_FOLDER.'/notes.md');

        $child = $this->newestChildIn($chatId);
        $page = $this->get(route('chats.subagents.files', [$chatId, $child->id]))->assertOk()->viewData('page');
        $hostActor = RecordReference::toActor($host->actorId)->toText();

        $this->assertCount(1, $page['props']['childFiles']);
        $this->assertSame([".DriverRunEvent@{$hostActor}"], $page['liveProps']['childFiles']['listeners'][0]['events']);
    }
}
