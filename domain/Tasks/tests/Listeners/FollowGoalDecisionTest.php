<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Listeners;

use App\Engine\Options\None;
use Domain\Core\Agents\Events\GoalDecided;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\ReturnUnbegunTask;
use Domain\Tasks\Listeners\FollowGoalDecision;
use Domain\Tasks\Support\TaskGoals;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FollowGoalDecision::class)]
final class FollowGoalDecisionTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_a_granted_task_is_told_of_and_looked_at_again_and_no_grant_says_nothing(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;
        $offer = $this->app->make(TaskGoals::class)->bestFor($agent->actorId());
        $jobs = Bus::fake([NotifyTaskChange::class, ReturnUnbegunTask::class]);

        $this->listen(new GoalDecided($agent->actorId(), new None()));
        $this->listen(new GoalDecided($agent->actorId(), $offer));

        $news = $jobs->dispatched(NotifyTaskChange::class);
        $this->assertCount(1, $news);
        $this->assertSame([$taskId, TaskNews::Next], [$news[0]->taskId, $news[0]->news]);
        $jobs->assertDispatchedTimes(ReturnUnbegunTask::class, 1);
    }

    /**
     * Has the listener follow the decision.
     */
    private function listen(GoalDecided $event): void
    {
        $this->app->make(FollowGoalDecision::class)->handle($event);
    }
}
