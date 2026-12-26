<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Overview;

use Domain\Core\Agents\Overview\SubagentOverviewSection;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(SubagentOverviewSection::class)]
final class SubagentOverviewSectionTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_an_agent_reads_which_subagents_work_for_it_and_where(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);

        $section = $this->app->make(SubagentOverviewSection::class);

        [$line] = $section->linesFor($parent);

        $this->assertStringContainsString($child->name(), $line);
        $this->assertStringContainsString($inboxId, $line);
        $this->assertSame([], $section->linesFor($child));
    }
}
