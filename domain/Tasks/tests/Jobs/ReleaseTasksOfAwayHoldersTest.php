<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\ReleaseTasksOfAwayHolders;
use Domain\Tasks\Jobs\ReleaseTasksOfOfflineAgent;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseTasksOfAwayHolders::class)]
final class ReleaseTasksOfAwayHoldersTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsOnlineAgents;

    public function test_an_agent_that_left_long_ago_loses_its_tasks_and_one_just_gone_or_online_keeps_them(): void
    {
        Queue::fake([ReleaseTasksOfOfflineAgent::class, HandOutTasks::class, StartWithNotice::class]);
        $this->actor();
        $long = $this->onlineAgent();
        $old = $this->taskFor($long)->id;
        $this->dispatch(new MarkActorOfflineCommand($long->actorId()));
        $this->travel(25)->hours();
        $recent = $this->onlineAgent();
        $fresh = $this->taskFor($recent)->id;
        $this->dispatch(new MarkActorOfflineCommand($recent->actorId()));
        $online = $this->onlineAgent();
        $held = $this->taskFor($online)->id;

        $this->app->call([new ReleaseTasksOfAwayHolders(), 'handle']);

        $this->assertFalse($this->taskNow($old)->holder_actor_id->isDefined());
        $this->assertTrue($this->taskNow($fresh)->isHeldBy($recent));
        $this->assertTrue($this->taskNow($held)->isHeldBy($online));
    }

    #[WritesRecords('more holders than commands make in one test')]
    public function test_rounds_reach_an_overdue_agent_behind_500_recently_absent_holders(): void
    {
        Queue::fake([ReleaseTasksOfOfflineAgent::class, HandOutTasks::class, StartWithNotice::class]);
        $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;
        $this->dispatch(new MarkActorOfflineCommand($agent->actorId()));
        $this->travel(25)->hours();
        $this->seedRecentlyAbsentHolders($taskId, 501);

        foreach (range(1, 5) as $round) {
            $queries = $this->queriesOn('actor_presences', fn () => $this->release());
            $this->assertCount(2, $queries, "Round {$round}");
        }

        $this->assertTrue($this->taskNow($taskId)->isHeldBy($agent));

        $this->release();

        $this->assertFalse($this->taskNow($taskId)->holder_actor_id->isDefined());
    }

    private function release(): void
    {
        $this->forgetSharedServices();
        $this->app->call([new ReleaseTasksOfAwayHolders(), 'handle']);
    }

    /**
     * Holders that sort before any agent, each with a copy of the task and a sign from a moment ago.
     */
    #[WritesRecords('More absent holders than a test has time to make.')]
    private function seedRecentlyAbsentHolders(string $taskId, int $count): void
    {
        $task = (array) DB::table('tasks')->where('id', $taskId)->first();
        $presence = (array) DB::table('actor_presences')->where('actor_id', $task['holder_actor_id'])->first();
        $tasks = [];
        $presences = [];

        foreach (range(1, $count) as $offset) {
            $holderId = sprintf('%026d', $offset);
            $tasks[] = array_replace($task, [
                'id' => (string) Str::ulid(),
                'number' => $task['number'] + $offset,
                'holder_actor_id' => $holderId,
            ]);
            $presences[] = array_replace($presence, [
                'id' => (string) Str::ulid(),
                'actor_id' => $holderId,
                'last_sign_at' => now(),
            ]);
        }

        DB::table('tasks')->insert($tasks);
        DB::table('actor_presences')->insert($presences);
    }
}
