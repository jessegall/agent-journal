<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Presence\Events\ActorPresenceSigned;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Tasks\Jobs\SettleFreeAgent;
use Domain\Tasks\Listeners\SettleAgentAtTurnEnd;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SettleAgentAtTurnEnd::class)]
final class SettleAgentAtTurnEndTest extends EngineTestCase
{
    public function test_an_ended_run_and_an_agent_that_comes_online_are_looked_after(): void
    {
        Queue::fake([SettleFreeAgent::class]);

        $this->hear(new DriverRunEnded('run', 'first', 'inbox:1'));
        $this->hear(new ActorPresenceSigned('second', true));

        Queue::assertPushed(SettleFreeAgent::class, static fn (SettleFreeAgent $job): bool => $job->actorId === 'first');
        Queue::assertPushed(SettleFreeAgent::class, static fn (SettleFreeAgent $job): bool => $job->actorId === 'second');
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
