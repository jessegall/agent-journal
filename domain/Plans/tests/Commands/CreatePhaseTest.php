<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Events\PhaseCreated;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreatePhaseCommand::class)]
final class CreatePhaseTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

    public function test_phases_line_up_at_the_plan_s_end(): void
    {
        $plan = $this->plan();
        $actor = $this->actor()->actorId();

        $this->recordEvents();

        $first = $this->dispatch(new CreatePhaseCommand($plan->id, CreatePhaseData::new('Build', 'It runs.')));

        $second = $this->dispatch(new CreatePhaseCommand($plan->id, CreatePhaseData::new('Ship', 'It is out.')));

        $this->assertSame([1, 2], [$first->position, $second->position]);
        $this->assertRaised(PhaseCreated::class);
    }
}
