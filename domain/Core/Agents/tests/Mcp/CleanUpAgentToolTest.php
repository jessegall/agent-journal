<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Engine\Docker\Contracts\DockerService;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Mcp\Tools\CleanUpAgentTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CleanUpAgentTool::class)]
final class CleanUpAgentToolTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsBackgroundProcesses;

    public function test_one_that_runs_nothing_answers_with_the_agent_it_cleaned_up(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->asActor($parent, static fn () => JournalServer::tool(CleanUpAgentTool::class, ['agent' => $child->id])
            ->assertHasNoErrors()
            ->assertSee($child->id)
            ->assertDontSee(__('agents.mcp.tools.clean_up.stopped')));
    }

    public function test_an_agent_reads_what_keeps_its_child_and_cleans_up_once_nothing_does(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $arguments = ['agent' => $child->id, 'lostFiles' => ['notes.txt']];
        $cleanUp = static fn () => JournalServer::tool(CleanUpAgentTool::class, $arguments);

        $this->asActor($parent, static fn () => $cleanUp()->assertHasErrors([__('agents.clean_up.at_work')]));

        $this->backgroundProcessOf($child, $inboxId, 'route search', 'grep -r routes app');
        $this->endTurnsOf($child);
        $this->app->instance(DockerService::class, new SeenDocker());
        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->asActor($parent, static fn () => $cleanUp()
            ->assertHasNoErrors()
            ->assertSee([__('agents.mcp.tools.clean_up.stopped'), 'route search']));

        $this->assertTrue(Agent::query()->findOrFail($child->id)->is_dismissed);
    }
}
