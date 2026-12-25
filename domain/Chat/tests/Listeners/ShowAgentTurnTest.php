<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Listeners\ShowAgentTurn;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShowAgentTurn::class)]
final class ShowAgentTurnTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsToolCalls;

    public function test_the_viewers_get_the_turn_and_who_they_are_is_kept_no_longer_than_the_run(): void
    {
        $owner = $this->actor();
        $agent = $this->newActor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$owner, $agent])->id;
        $members = $this->app->make(ChatMemberCache::class);

        Event::fake([ChatAgentTurnShown::class]);

        $runId = $this->startChatRun($agent, $chatId);

        Event::assertDispatched(
            ChatAgentTurnShown::class,
            static fn (ChatAgentTurnShown $shown): bool => $shown->viewerIds === [$owner->actorId()],
        );

        $this->assertSame([], $this->queriesOn('inbox_members', static fn () => $members->idsOf($chatId)));

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertCount(1, $this->queriesOn('inbox_members', static fn () => $members->idsOf($chatId)));
    }

    public function test_the_stop_button_works_in_the_browser_when_the_agent_reaches_the_journal_by_another_name(): void
    {
        $owner = $this->actor();
        $agent = $this->newActor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$owner, $agent])->id;

        URL::useOrigin(config('journal.docker.journal_origin'));

        Event::fake([ChatAgentTurnShown::class]);

        $this->startChatRun($agent, $chatId);

        Event::assertDispatched(
            ChatAgentTurnShown::class,
            static fn (ChatAgentTurnShown $shown): bool => str_starts_with($shown->stop->get()->url, '/actions/'),
        );
    }
}
