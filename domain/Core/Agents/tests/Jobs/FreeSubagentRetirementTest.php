<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use Domain\Core\Agents\Jobs\FreeSubagentRetirement;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(FreeSubagentRetirement::class)]
final class FreeSubagentRetirementTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_subagent_whose_report_was_read_goes_at_once_and_one_at_work_stays(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $busy = $this->childOf($parent);

        $reportId = $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));

        $this->asActor($parent, fn () => $this->dispatch(new ReadMessagesCommand([$inboxId], [$reportId => 1])));
        $this->travel(1)->minutes();

        $this->app->call([new FreeSubagentRetirement(), 'handle']);

        $this->assertTrue($this->isDismissed($child));
        $this->assertFalse($this->isDismissed($busy));
    }

    private function isDismissed(AgentResource $subagent): bool
    {
        return Agent::query()->findOrFail($subagent->id)->is_dismissed;
    }
}
