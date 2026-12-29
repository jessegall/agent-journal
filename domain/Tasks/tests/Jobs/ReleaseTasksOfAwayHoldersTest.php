<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\ReleaseTasksOfAwayHolders;
use Domain\Tasks\Jobs\ReleaseTasksOfOfflineAgent;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseTasksOfAwayHolders::class)]
final class ReleaseTasksOfAwayHoldersTest extends EngineTestCase
{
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
}
