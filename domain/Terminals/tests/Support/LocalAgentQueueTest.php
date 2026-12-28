<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Terminals\Support\LocalAgentQueue;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(LocalAgentQueue::class)]
final class LocalAgentQueueTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use DispatchesLocalAgents;

    public function test_agents_that_start_together_are_looked_up_at_once(): void
    {
        $parent = $this->startedParent();
        $queue = $this->app->make(LocalAgentQueue::class);

        $queriesOf = fn (): int => count($this->queriesOn('driver_runs', static function () use ($parent, $queue): void {
            $queue->sendAgainWhenLost($parent->agent_actor_id);
        }));

        $this->dispatchedBy($parent, role: 'Ada');

        $forOne = $queriesOf();

        $this->dispatchedBy($parent, role: 'Ben');
        $this->dispatchedBy($parent, role: 'Cas');

        $this->assertSame(1, $forOne);
        $this->assertSame($forOne, $queriesOf());
        $this->assertCount(3, $queue->take($parent->agent_actor_id));
    }
}
