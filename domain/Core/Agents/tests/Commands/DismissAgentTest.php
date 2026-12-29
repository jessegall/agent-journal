<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\EndProgramsOfAgent;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Agents\WorkProgresses;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DismissAgentCommand::class)]
final class DismissAgentTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsBackgroundProcesses;

    public function test_a_child_can_be_dismissed_once_and_its_report_stays(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->openRun($child, $inboxId);
        $runId = DriverRun::query()->openOfActor($child->actorId())->firstOrFail()->id;
        $this->endTurnsOf($child);
        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->recordEvents();

        $command = new DismissAgentCommand($child->id);

        $this->assertTrue($this->dispatch($command)->isDismissed);
        $this->assertTrue($this->dispatch($command)->isDismissed);
        $this->assertRaisedTimes(AgentDismissed::class, 1);

        Queue::assertPushed(
            EndProgramsOfAgent::class,
            static fn (EndProgramsOfAgent $job): bool => $job->runIds === [$runId],
        );

        $this->assertRaised(
            AgentDismissed::class,
            static fn (AgentDismissed $event): bool => $event->parentActorId->get() === $parent->actorId(),
        );

        $progress = $this->domain(AgentsApi::class)->findMany(
            AgentFilters::all()->only($child->id),
            $this->app->make(WorkProgresses::class),
        );

        $this->assertSame('The routes are ready.', $progress[$child->id]->result->get());
    }

    public function test_a_child_that_has_not_finished_its_work_cannot_be_dismissed(): void
    {
        Queue::fake();

        [, $child] = $this->assignedFamily();

        $this->expectException(AgentRefused::class);
        $this->dispatch(new DismissAgentCommand($child->id));
    }
}
