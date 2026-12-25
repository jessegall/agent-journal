<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\ForceSubagentCleanUp\ForceSubagentCleanUpCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\AssertsRefusals;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ForceSubagentCleanUpCommand::class)]
final class ForceSubagentCleanUpTest extends EngineTestCase
{
    use AssertsRefusals;
    use SeedsAssignments;

    public function test_a_user_ends_the_work_of_a_subagent_and_no_agent_can(): void
    {
        Queue::fake();

        $launcher = Mockery::spy(DriverLauncher::class);

        $this->app->instance(DriverLauncher::class, $launcher);

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $command = new ForceSubagentCleanUpCommand($child->id);

        $this->openRun($child, $inboxId);

        $this->assertRefused(__('agents.refused.force_by_agent'), $parent, $command);
        $this->assertFalse(Agent::query()->findOrFail($child->id)->is_dismissed);

        $user = $this->newActor();

        $this->assertTrue($this->asActor($user, fn (): bool => $this->dispatch($command)->isDismissed));
        $this->assertTrue(DriverRun::query()->openOfActor($child->actorId())->doesntExist());

        $launcher->shouldHaveReceived('stopAgentContainer')->with($child->actorId());
    }
}
