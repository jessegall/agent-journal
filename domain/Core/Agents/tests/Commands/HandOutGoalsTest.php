<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\HandOutGoals\HandOutGoalsCommand;
use Domain\Core\Agents\Jobs\HandOutGoals;
use Domain\Core\Agents\Jobs\HandOutNextGoal;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HandOutGoalsCommand::class)]
final class HandOutGoalsTest extends EngineTestCase
{
    public function test_several_agents_are_ordered_on_the_queue_one_goes_straight_on_and_none_does_nothing(): void
    {
        Queue::fake([HandOutGoals::class, HandOutNextGoal::class]);
        $this->actor();
        $first = '01jabcdefghjkmnpqrstvwxyz0';
        $second = '01jabcdefghjkmnpqrstvwxyz1';

        $this->dispatch(new HandOutGoalsCommand([]));
        $this->dispatch(new HandOutGoalsCommand([$first]));
        $this->dispatch(new HandOutGoalsCommand([$first, $second]));

        Queue::assertPushedTimes(HandOutNextGoal::class, 1);
        Queue::assertPushedTimes(HandOutGoals::class, 1);
        Queue::assertPushed(
            HandOutGoals::class,
            static fn (HandOutGoals $job): bool => $job->actorIds === [$first, $second],
        );
    }
}
