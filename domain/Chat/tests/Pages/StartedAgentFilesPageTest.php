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
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartedAgentFilesPage::class)]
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
        $shown = $this->get(route('chats.subagents.files', [$chatId, $child->id]));
        $hostActor = RecordReference::toActor($host->actorId)->toText();

        $shown->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('childTab', 'files')
            ->has('childFiles', 1));

        $live = $shown->viewData('page')['liveProps']['childFiles'];

        $this->assertSame([".DriverRunEvent@{$hostActor}"], $live['listeners'][0]['events']);
    }
}
