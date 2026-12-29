<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Chat\Broadcasts\ChatTabStandingShown;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Enums\ChatTabStatus;
use Domain\Chat\Listeners\ShowChatTabStanding;
use Domain\Chat\Support\ChatTabReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowChatTabStanding::class)]
final class ShowChatTabStandingTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_the_users_of_a_chat_get_how_it_stands_as_its_tab_shows_it_on_a_visit(): void
    {
        $viewer = $this->actor();
        $agent = $this->agentActor();
        $openId = $this->openInbox('Open', [$viewer])->id;
        $chatId = $this->openInbox('Beside', [$viewer, $agent])->id;

        Event::fake([ChatTabStandingShown::class]);

        $runId = $this->startChatRun($agent, $chatId);

        $this->assertNewestIsWhatAVisitShows($openId, $chatId);

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertNewestIsWhatAVisitShows($openId, $chatId);

        $statuses = Event::dispatched(ChatTabStandingShown::class)
            ->map(static fn (array $sent): ChatTabStatus => $sent[0]->standing->displayStatus->get())
            ->unique();

        $this->assertGreaterThan(1, $statuses->count());
    }

    /**
     * Checks that the newest broadcast holds the same as the tab the server makes now.
     */
    private function assertNewestIsWhatAVisitShows(string $openId, string $chatId): void
    {
        $viewer = $this->current()->actor();
        $tabs = $this->app->make(ChatTabReader::class)->tabsOf($viewer, $this->chatOf($openId));
        $tab = array_find($tabs, static fn (ChatTabData $tab): bool => $tab->key === $chatId);
        $shown = Event::dispatched(ChatTabStandingShown::class)->last()[0];

        $this->assertSame([[$viewer->actorId()], $chatId], [$shown->viewerIds, $shown->inboxId]);
        $this->assertSame(
            array_intersect_key($tab->toArray(), $shown->standing->toArray()),
            $shown->standing->toArray(),
        );
    }

    /**
     * The chat with its members, as its page reads it.
     */
    private function chatOf(string $inboxId): InboxContract
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);

        return $this->domain(InboxesApi::class)->findFirst($filters)->get();
    }
}
