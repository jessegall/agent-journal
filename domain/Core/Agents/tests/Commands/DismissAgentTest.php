<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\WorkProgresses;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DismissAgentCommand::class)]
final class DismissAgentTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_child_can_be_dismissed_once_and_its_report_stays(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->recordEvents();

        $command = new DismissAgentCommand($child->id);

        $this->assertTrue($this->dispatch($command)->isDismissed);
        $this->assertTrue($this->dispatch($command)->isDismissed);
        $this->assertRaisedTimes(AgentDismissed::class, 1);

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
