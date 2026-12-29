<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\ReleaseTasksOfOfflineAgent;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseTasksOfOfflineAgent::class)]
final class ReleaseTasksOfOfflineAgentTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_going_offline_with_a_task_plans_its_release_after_the_hours_of_the_setting(): void
    {
        Queue::fake([ReleaseTasksOfOfflineAgent::class, HandOutTasks::class, StartWithNotice::class]);
        [$agent] = $this->awayAgent();

        Queue::assertPushed(
            ReleaseTasksOfOfflineAgent::class,
            static fn (ReleaseTasksOfOfflineAgent $job): bool => $job->hours === 24 && $job->delay !== null,
        );
        $this->assertSame($agent->actorId(), Queue::pushed(ReleaseTasksOfOfflineAgent::class)->sole()->actorId);
    }

    public function test_an_agent_away_all_that_time_loses_its_tasks(): void
    {
        Queue::fake([ReleaseTasksOfOfflineAgent::class, HandOutTasks::class, StartWithNotice::class]);
        [$agent, $taskId] = $this->awayAgent();

        $this->travel(25)->hours();
        $this->release($agent);

        $this->assertFalse($this->taskNow($taskId)->holder_actor_id->isDefined());
    }

    public function test_an_agent_that_is_back_or_gave_a_sign_since_keeps_them(): void
    {
        Queue::fake([ReleaseTasksOfOfflineAgent::class, HandOutTasks::class, StartWithNotice::class]);
        [$agent, $taskId] = $this->awayAgent();

        $this->travel(23)->hours();
        $this->release($agent);
        $this->dispatch(new RecordActorPresenceCommand($agent->actorId()));
        $this->travel(2)->hours();
        $this->release($agent);

        $this->assertTrue($this->taskNow($taskId)->isHeldBy($agent));
    }

    /**
     * An agent that went offline with a task a user gave it.
     *
     * @return array{Actor, string}
     */
    private function awayAgent(): array
    {
        $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;

        $this->dispatch(new MarkActorOfflineCommand($agent->actorId()));

        return [$agent, $taskId];
    }

    /**
     * Runs the planned release as the queue does.
     */
    private function release(Actor $agent): void
    {
        $this->app->call([new ReleaseTasksOfOfflineAgent($agent->actorId(), 24), 'handle']);
    }
}
