<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Overview;

use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Overview\StoppedAgentSection;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StoppedAgentSection::class)]
final class StoppedAgentSectionTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_child_that_is_kept_on_purpose_is_not_named(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are read.'));

        $section = $this->app->make(StoppedAgentSection::class);

        $this->assertCount(1, $section->linesFor($parent));
        $this->assertSame([], $section->linesFor($child));

        $this->dispatch(new UpdateAgentCommand($child->id, UpdateAgentData::new(isKept: true)));

        $this->assertSame([], $this->app->make(StoppedAgentSection::class)->linesFor($parent));
    }
}
