<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\States\Contracts\StateBuilder;
use Domain\Plans\Commands\ActivatePlanWork\ActivatePlanWorkCommand;
use Domain\Plans\Support\States\StartPayloads\PlanWorkStart;
use Domain\Plans\Tests\Fixtures\PlanFixtures;
use Domain\Plans\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;

/**
 * The plan's working frame goes on the stack of the agent that runs the activation.
 */
#[TestsCommand(ActivatePlanWorkCommand::class)]
final class ActivatePlanWorkTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['plans', 'phases', 'phase_tasks', 'number_groups', 'agent_stacks', 'shell_receipts'];

    public function test_the_plan_goes_on_the_starting_agents_stack(): void
    {
        $this->journal->owner()->agent('Planner');
        $plan = $this->journal->fixtures(PlanFixtures::class)->createPlan('Release');

        $this->journal->actAs('Planner')->run(new ActivatePlanWorkCommand($plan->id));

        $working = $this->app->make(StateBuilder::class)->make(new PlanWorkStart($plan->id));
        $this->journal->stateOn('Planner', $working, fn (StateHandle $plan) => $plan);
    }
}
