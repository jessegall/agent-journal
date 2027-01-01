<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Overview;

use Domain\Core\Agents\Jobs\DoneAgentRetirement;
use Domain\Core\Agents\Overview\StartedAgentSection;
use Domain\Core\Agents\Overview\StoppedAgentSection;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartedAgentSection::class)]
final class StartedAgentSectionTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_an_agent_reads_which_children_work_for_it_and_where(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);

        $section = $this->app->make(StartedAgentSection::class);

        [$line] = $section->linesFor($parent);

        $this->assertStringContainsString($child->name(), $line);
        $this->assertStringContainsString($inboxId, $line);
        $this->assertSame([], $section->linesFor($child));
    }

    public function test_a_child_that_stopped_leaves_the_list_of_those_at_work(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $working = $this->childOf($parent);

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are read.'));

        $this->app->call([new DoneAgentRetirement(), 'handle']);

        $atWork = $this->app->make(StartedAgentSection::class)->linesFor($parent);
        $stopped = $this->app->make(StoppedAgentSection::class)->linesFor($parent);

        $this->assertCount(1, $atWork);
        $this->assertStringContainsString($working->name(), $atWork[0]);
        $this->assertCount(1, $stopped);
        $this->assertStringContainsString($child->name(), $stopped[0]);
        $this->assertStringContainsString($inboxId, $stopped[0]);
    }
}
