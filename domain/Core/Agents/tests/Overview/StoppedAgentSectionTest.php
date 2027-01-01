<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Overview;

use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Jobs\DoneAgentRetirement;
use Domain\Core\Agents\Overview\StoppedAgentSection;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StoppedAgentSection::class)]
final class StoppedAgentSectionTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_child_that_will_be_retired_is_hidden_until_it_is_kept(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $brief = new ReadMessagesCommand([$inboxId], [$briefId => 1]);

        $this->asActor($child, fn () => $this->dispatch($brief));

        $reportId = $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are read.'));
        $report = new ReadMessagesCommand([$inboxId], [$reportId => 1]);

        $this->asActor($parent, fn () => $this->dispatch($report));

        $section = $this->app->make(StoppedAgentSection::class);

        $this->app->call([new DoneAgentRetirement(), 'handle']);

        $this->assertSame([], $section->linesFor($parent));

        $this->dispatch(new UpdateAgentCommand($child->id, UpdateAgentData::new(isKept: true)));

        $this->app->call([new DoneAgentRetirement(), 'handle']);

        $lines = $section->linesFor($parent);

        $this->assertCount(1, $lines);
        $this->assertStringContainsString($child->id, $lines[0]);
        $this->assertSame([], $section->linesFor($child));
    }
}
