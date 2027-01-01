<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Domains\QueryLimit;
use App\Engine\Sessions\TurnLock;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Jobs\StartForHeldNotices;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Support\OwnerInboxReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(StartForHeldNotices::class)]
final class StartForHeldNoticesTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsAssignments;
    use SeedsInbox;

    public function test_only_a_notice_the_agent_is_to_be_started_for_is_tried_again(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $waiting = $this->agentActor();
        $listening = $this->agentActor();
        $inbox = $this->openInbox('Talk', $user, $waiting);

        $this->openInbox('Other talk', $user, $listening);

        $this->dispatch(new StartWithNoticeCommand($waiting->actorId(), HoldAgentNoticeData::new('plan:1', 'Go.')));
        $this->dispatch(new HoldAgentNoticeCommand($listening->actorId(), HoldAgentNoticeData::new('task:1', 'Own.')));

        $this->app->call([new StartForHeldNotices(), 'handle']);

        $rounds = Queue::pushed(StartWithNotice::class, static fn (StartWithNotice $job): bool => $job->isRetriedByRound);

        $this->assertCount(1, $rounds);

        $this->assertSame([$waiting->actorId(), $inbox->id, 'plan:1'], [
            $rounds[0]->actorId,
            $rounds[0]->inboxId,
            $rounds[0]->source,
        ]);
    }

    public function test_the_round_shows_the_start_of_news_that_has_none_and_writes_it_once(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), HoldAgentNoticeData::new('task:1', 'Held.')));
        $this->dispatch(new StartWithNoticeCommand($agent->actorId(), HoldAgentNoticeData::new('plan:1', 'Go.')));
        $this->openInbox('Talk', $user, $agent);

        $this->assertSame(0, AgentStart::query()->count());

        $first = $this->queriesOn('agent_starts', fn () => $this->app->call([new StartForHeldNotices(), 'handle']));
        $second = $this->queriesOn('agent_starts', fn () => $this->app->call([new StartForHeldNotices(), 'handle']));

        $this->assertSame(1, AgentStart::query()->count());
        $this->assertCount(1, preg_grep('/^insert/', $first));
        $this->assertSame([], preg_grep('/^(insert|update)/', $second));
    }

    #[WritesRecords('more held notices than a test has time to create one by one')]
    public function test_a_late_holder_is_retried_after_more_than_five_hundred_ordinary_notices(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $listening = $this->agentActor();
        $this->dispatch(new HoldAgentNoticeCommand($listening->actorId(), HoldAgentNoticeData::new('task:1', 'Own.')));
        $frame = ActorFrame::query()->forActor($listening->actorId())->forTypes(['agents.held_notices'])->sole();
        $rows = [];

        foreach (range(1, 501) as $number) {
            $rows[] = [
                ...$frame->getRawOriginal(),
                'id' => strtolower((string) Str::ulid()),
                'actor_id' => strtolower((string) Str::ulid()),
            ];
        }

        ActorFrame::query()->insert($rows);

        $waiting = $this->agentActor();
        $inbox = $this->openInbox('Talk', $user, $waiting);
        $this->dispatch(new StartWithNoticeCommand($waiting->actorId(), HoldAgentNoticeData::new('plan:1', 'Go.')));
        $busy = $this->agentActor();
        $this->openInbox('Busy', $user, $busy);
        $this->dispatch(new StartWithNoticeCommand($busy->actorId(), HoldAgentNoticeData::new('plan:2', 'Go.')));
        $lock = new TurnLock(DB::connectUsing('worker', config()->array('database.connections.pgsql')));
        $this->assertTrue($lock->hasTaken($busy->actorId()));
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        try {
            $this->app->call([new StartForHeldNotices(), 'handle']);
        } finally {
            $lock->release($busy->actorId());
        }

        Queue::assertPushed(StartWithNotice::class, static fn (StartWithNotice $job): bool => $job->isRetriedByRound && $job->actorId === $waiting->actorId() && $job->inboxId === $inbox->id);
        Queue::assertNotPushed(StartWithNotice::class, static fn (StartWithNotice $job): bool => $job->isRetriedByRound && $job->actorId === $busy->actorId());
    }

    public function test_inboxes_are_read_together_for_a_batch_of_holders(): void
    {
        Queue::fake([StartWithNotice::class]);
        $user = $this->actor();

        foreach (range(1, 5) as $number) {
            $agent = $this->agentActor();
            $this->openInbox('Talk', $user, $agent);
            $this->dispatch(new StartWithNoticeCommand($agent->actorId(), HoldAgentNoticeData::new('plan:1', 'Go.')));
        }

        $queries = $this->queriesOn('inboxes', fn () => $this->app->call([new StartForHeldNotices(), 'handle']));

        $this->assertLessThanOrEqual(3, count($queries));
    }

    public function test_holders_sharing_an_inbox_each_get_a_retry(): void
    {
        Queue::fake([StartWithNotice::class]);
        $user = $this->actor();
        $first = $this->agentActor();
        $second = $this->agentActor();
        $inbox = $this->openInbox('Talk', $user, $first, $second);
        $other = $this->newActor();
        $this->openInbox('Other', $other, $first);

        foreach ([$first, $second] as $agent) {
            $this->dispatch(new StartWithNoticeCommand($agent->actorId(), HoldAgentNoticeData::new('plan:1', 'Go.')));
        }

        $this->app->call([new StartForHeldNotices(), 'handle']);

        $rounds = Queue::pushed(StartWithNotice::class, static fn (StartWithNotice $job): bool => $job->isRetriedByRound);
        $this->assertCount(2, $rounds);
        $this->assertEqualsCanonicalizing([$first->actorId(), $second->actorId()], $rounds->pluck('actorId')->all());
        $this->assertSame([$inbox->id], $rounds->pluck('inboxId')->unique()->values()->all());
    }

    public function test_assignment_inboxes_are_read_together(): void
    {
        Queue::fake([StartWithNotice::class]);
        $this->actor();
        [, $first, $firstInbox] = $this->assignedFamily();
        [, $second, $secondInbox] = $this->assignedFamily();

        $reader = $this->app->make(OwnerInboxReader::class);
        $ids = [$first->actorId(), $second->actorId()];
        $inboxes = [];
        $queries = $this->queriesOn('agent_assignments', function () use ($reader, $ids, &$inboxes): void {
            $inboxes = $reader->inboxesAwaiting($ids);
        });

        $this->assertCount(1, $queries);
        $this->assertEqualsCanonicalizing([$firstInbox, $secondInbox], array_values($inboxes));
    }
}
