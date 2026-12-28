<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\TerminalDriver;
use Domain\Chat\Http\Pages\StartedAgentOverviewPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartedAgentOverviewPage::class)]
final class StartedAgentOverviewPageTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_it_shows_the_work_the_child_got_and_not_what_the_other_tabs_hold(): void
    {
        $host = $this->host();
        $chatId = $this->inboxWith($this->actor(), $host)->id;
        $runId = $this->startChatRun($host, $chatId, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'subagent launch');
        $this->play($runId, 'claude', 'subagent start');

        $address = route('chats.subagents.overview', [$chatId, $this->newestChildIn($chatId)->id]);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('childTab', 'overview')
            ->where('childOverview.work', self::RECORDED_WORK)
            ->missing('childFiles')
            ->missing('childMessages'));

        $live = $this->get($address)->viewData('page')['liveProps']['childOverview'];

        $this->assertGreaterThan(0, $live['throttle'], 'A quick tool that starts and ends has it read once.');

        $this->withExceptionHandling()->actingAs($this->newActor());

        $this->assertNotSame(200, $this->get($address)->getStatusCode());
    }
}
