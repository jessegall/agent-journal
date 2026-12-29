<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Presence\Events\ActorPresenceSigned;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Jobs\SettleFreeAgent;
use Domain\Tasks\Listeners\SettleAgentAtTurnEnd;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SettleAgentAtTurnEnd::class)]
final class SettleAgentAtTurnEndTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_ended_run_and_an_agent_that_comes_online_are_looked_after(): void
    {
        Queue::fake([SettleFreeAgent::class]);

        $this->hear(new DriverRunEnded('run', 'first', 'inbox:1'));
        $this->hear(new ActorPresenceSigned('second', true));

        Queue::assertPushed(SettleFreeAgent::class, static fn (SettleFreeAgent $job): bool => $job->actorId === 'first');
        Queue::assertPushed(SettleFreeAgent::class, static fn (SettleFreeAgent $job): bool => $job->actorId === 'second');
    }

    public function test_an_agent_that_takes_new_tasks_again_is_looked_after(): void
    {
        Queue::fake([SettleFreeAgent::class]);
        $this->actor();
        $agent = $this->agentActor();
        $id = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()))->first()->id;
        $this->dispatch(new UpdateAgentCommand($id, UpdateAgentData::new(takesNewTasks: false)));

        Queue::assertPushed(SettleFreeAgent::class, 0);

        $this->dispatch(new UpdateAgentCommand($id, UpdateAgentData::new(takesNewTasks: true)));

        Queue::assertPushed(SettleFreeAgent::class, 1);
    }

    #[TestWith(['Stop', true, 1])]
    #[TestWith(['Stop', false, 0])]
    #[TestWith(['PostToolUse', true, 0])]
    public function test_of_the_hooks_only_the_stop_that_ends_a_turn_counts(string $event, bool $changesTurn, int $looks): void
    {
        Queue::fake([SettleFreeAgent::class]);

        $this->hear(new HookCalled(
            'run',
            'actor',
            'inbox:1',
            $event,
            'hook',
            HookDecision::Allow,
            wasStopped: false,
            changesContext: false,
            changesTurn: $changesTurn,
        ));

        Queue::assertPushed(SettleFreeAgent::class, $looks);
    }

    /**
     * Passes the event to the listener.
     */
    private function hear(HookCalled|DriverRunEnded|ActorPresenceSigned $event): void
    {
        $this->app->make(SettleAgentAtTurnEnd::class)->handle($event);
    }
}
