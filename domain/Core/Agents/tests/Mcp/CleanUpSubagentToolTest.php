<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Mcp\Tools\CleanUpSubagentTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CleanUpSubagentTool::class)]
final class CleanUpSubagentToolTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_an_agent_reads_what_keeps_its_subagent_and_cleans_up_once_nothing_does(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $arguments = ['agent' => $child->id, 'lostFiles' => ['notes.txt']];
        $cleanUp = static fn () => JournalServer::tool(CleanUpSubagentTool::class, $arguments);

        $this->asActor($parent, static fn () => $cleanUp()->assertHasErrors([__('agents.clean_up.at_work')]));

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->asActor($parent, static fn () => $cleanUp()->assertHasNoErrors());

        $this->assertTrue(Agent::query()->findOrFail($child->id)->is_dismissed);
    }
}
