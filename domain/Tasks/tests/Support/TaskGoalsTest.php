<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Support\TaskGoals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskGoals::class)]
final class TaskGoalsTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_it_offers_the_next_task_as_it_stands_and_nothing_where_agents_choose(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $task = $this->taskFor($agent);
        $goals = $this->app->make(TaskGoals::class);

        $offer = $goals->bestFor($agent->actorId())->get();
        $this->dispatch(new UpdateSettingCommand(TasksRootState::AGENTS_CHOOSE, true));
        $chosen = $goals->bestFor($agent->actorId());

        $this->assertSame(
            [$task->id, $agent->actorId(), $task->holderRevision, 20, true, false],
            [
                $offer->record->id,
                $offer->actorId,
                $offer->holderRevision,
                $offer->priority,
                $offer->isAssigned,
                $offer->isOrdered,
            ],
        );
        $this->assertTrue($chosen->isEmpty());
    }

    public function test_only_an_agent_with_a_task_started_is_at_work(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $working = $this->onlineAgent();
        $idle = $this->onlineAgent();
        $this->taskFor($working);
        $this->taskFor($idle);
        $goals = $this->app->make(TaskGoals::class);
        $goals->grant($goals->bestFor($working->actorId())->get());

        $active = $goals->activeAmong([$working->actorId(), $idle->actorId()]);

        $this->assertSame([$working->actorId()], $active);
    }
}
