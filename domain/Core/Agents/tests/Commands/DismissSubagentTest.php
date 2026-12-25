<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\DismissSubagent\DismissSubagentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\SubagentDismissed;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\SubagentProgresses;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DismissSubagentCommand::class)]
final class DismissSubagentTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_subagent_can_be_dismissed_once_and_its_report_stays(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->recordEvents();

        $command = new DismissSubagentCommand($child->id);

        $this->assertTrue($this->dispatch($command)->isDismissed);
        $this->assertTrue($this->dispatch($command)->isDismissed);
        $this->assertRaisedTimes(SubagentDismissed::class, 1);

        $this->assertRaised(
            SubagentDismissed::class,
            static fn (SubagentDismissed $event): bool => $event->parentActorId->get() === $parent->actorId(),
        );

        $progress = $this->domain(AgentsApi::class)->findMany(
            AgentFilters::all()->only($child->id),
            $this->app->make(SubagentProgresses::class),
        );

        $this->assertSame('The routes are ready.', $progress[$child->id]->result->get());
    }

    public function test_a_subagent_that_has_not_finished_its_work_cannot_be_dismissed(): void
    {
        Queue::fake();

        [, $child] = $this->assignedFamily();

        $this->expectException(AgentRefused::class);
        $this->dispatch(new DismissSubagentCommand($child->id));
    }
}
