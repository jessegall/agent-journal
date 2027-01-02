<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\States\StateTypeRegistry;
use Domain\Chat\Http\Extensions\UntakenNewsChatNotice;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Jobs\LookForUntakenNews;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\States\UntakenNewsState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(UntakenNewsChatNotice::class)]
final class UntakenNewsChatNoticeTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_chat_of_an_agent_that_takes_no_news_needs_its_user(): void
    {
        $this->freezeSecond();

        Queue::fake([LookForUntakenNews::class, StartWithNotice::class]);

        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Work', $this->actor(), $agent)->id;
        $otherId = $this->openInbox('Other', $this->actor())->id;
        $data = HoldAgentNoticeData::new('notice:1', 'Something waits for you.');

        $this->dispatch(new StartWithNoticeCommand($agent->actorId(), $data));

        $this->assertTrue($this->source()->noticeOf($inboxId, $agent->actorId())->isEmpty());

        $since = now()->toImmutable();

        $this->travel(11)->minutes();

        $this->lookFor($agent);

        $notice = $this->source()->noticeOf($inboxId, $agent->actorId())->get();

        $this->assertSame(trans_choice('chat.untaken_news.notice', 1), $notice->text);
        $this->assertEquals($since, $notice->since->get());
        $this->assertSame([$inboxId], $this->source()->waitingAmong($this->membersOf([$inboxId, $otherId])));
    }

    public function test_a_list_of_fifty_chats_is_read_in_as_many_queries_as_one_of_five(): void
    {
        $this->freezeSecond();

        Queue::fake([LookForUntakenNews::class, StartWithNotice::class]);

        $user = $this->actor();
        $accountId = $this->codexAccount('Agent');
        $first = $this->agentOn($accountId);
        $inboxIds = [$this->openInbox('Work 1', $user, $first)->id];
        $agentIds = [];

        foreach (range(2, 50) as $number) {
            $agent = $this->agentOn($accountId);

            $inboxIds[] = $this->openInbox("Work {$number}", $user, $agent)->id;
            $agentIds[] = $agent->actorId();
        }

        $data = HoldAgentNoticeData::new('notice:1', 'Something waits for you.');
        $this->dispatch(new StartWithNoticeCommand($first->actorId(), $data));
        $this->travel(11)->minutes();
        $this->lookFor($first);
        $this->seedWaitingNews($first, $agentIds);

        $five = $this->listQuestions(array_slice($inboxIds, 0, 5), 5);
        $fifty = $this->listQuestions($inboxIds, 50);

        $this->assertSame($five, $fifty);
    }

    /**
     * Copies the stored notice to the other agents in the query-count fixture.
     *
     * @param  Actor  $source
     * @param  list<string>  $agentIds
     * @return void
     */
    #[WritesRecords('Moving fifty agents through the same notice exceeds the query test’s time budget.')]
    private function seedWaitingNews(Actor $source, array $agentIds): void
    {
        $type = StateTypeRegistry::nameOfClass(UntakenNewsState::class);
        $frame = DB::table('actor_frames')->where('actor_id', $source->actorId())->where('type', $type)->sole();

        $frames = array_map(static fn (string $actorId): array => [
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => $actorId,
            'depth' => $frame->depth,
            'type' => $type,
            'data' => $frame->data,
            'created_at' => $frame->created_at,
            'updated_at' => $frame->updated_at,
        ], $agentIds);

        DB::table('actor_frames')->insert($frames);
        DB::table('agents')->whereIn('actor_id', $agentIds)->update(['is_news_untaken' => true]);
    }

    /**
     * How many queries a list of the chats asks, each of which needs its user.
     *
     * @param  list<string>  $inboxIds
     * @param  int  $waiting
     * @return int
     */
    private function listQuestions(array $inboxIds, int $waiting): int
    {
        $members = $this->membersOf($inboxIds);

        $this->app->forgetScopedInstances();

        return count($this->questionsOf(function () use ($inboxIds, $members, $waiting): void {
            $this->assertCount($waiting, $this->source()->waitingAmong($members));

            $this->source()->reloadEventsOf($inboxIds);
        }));
    }

    /**
     * The actors in each of the chats, by its id.
     *
     * @param  list<string>  $inboxIds
     * @return array<string, list<string>>
     */
    private function membersOf(array $inboxIds): array
    {
        return $this->app->make(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only($inboxIds))
            ->mapWithKeys(static fn (InboxContract $inbox): array => [$inbox->id => $inbox->memberActorIds()])
            ->all();
    }

    /**
     * Runs the queued look while the agent is connected.
     */
    private function lookFor(Actor $agent): void
    {
        $this->dispatch(new RecordActorPresenceCommand($agent->actorId()));

        $this->app->call([Queue::pushed(LookForUntakenNews::class)->last(), 'handle']);
    }

    /**
     * The source as a new request makes it.
     */
    private function source(): UntakenNewsChatNotice
    {
        return $this->app->make(UntakenNewsChatNotice::class);
    }
}
