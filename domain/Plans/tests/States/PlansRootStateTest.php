<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\States;

use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanStatusReported;
use Domain\Plans\States\PlansRootState;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(PlansRootState::class)]
final class PlansRootStateTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_stale_approval_does_not_notify_the_owner(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        $owner = $this->agentActor();
        $command = new CreatePlanCommand(CreatePlanData::new(title: 'Release train', brief: 'Prepare the release.'));
        $plan = $this->asActor($owner, fn () => $this->dispatch($command));
        $event = new PlanStatusReported($plan->id, $owner->actorId(), PlanStatus::Approved);

        $this->dispatch(new ListenEventCommand($owner->actorId(), $event));

        Queue::assertNotPushed(StartWithNotice::class);

        $this->assertTrue($this->toolRequestOf($owner)->context->isEmpty());
    }
}
