<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanCreated;

#[Tests(CreatePlanCommand::class)]
final class CreatePlanTest extends EngineTestCase
{
    public function test_a_plan_starts_as_a_draft_with_the_next_number(): void
    {
        $this->recordEvents();
        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreatePlanCommand($authenticatedActorId, CreatePlanData::from([
            'title' => 'Ship it',
            'brief' => 'Release 6.',
        ])));

        $second = $this->dispatch(new CreatePlanCommand($authenticatedActorId, CreatePlanData::from([
            'title' => 'Then rest',
            'brief' => '',
        ])));

        $this->assertSame([PlanStatus::Draft, $first->number + 1], [$first->status, $second->number]);
        $this->assertRaised(PlanCreated::class);
    }
}
