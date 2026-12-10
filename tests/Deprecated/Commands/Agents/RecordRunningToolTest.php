<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\RecordRunningTool\RecordRunningToolCommand;
use App\Agents\Dtos\RunningToolChange;
use App\Agents\Dtos\ToolLine;
use App\Resolvers\Agents\AgentResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A tool call the agent's hooks let run names the agent's activity line; it finishes, and a new turn clears it.
 */
#[TestsCommand(RecordRunningToolCommand::class)]
final class RecordRunningToolTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_started_tool_is_named_then_finished_then_cleared(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $line = ToolLine::shell('ls');

        $this->journal->asSystem(new RecordRunningToolCommand($agent->id, RunningToolChange::start($line)));
        $started = AgentResolver::one($agent->id)->resolve()->runningTool;
        $this->assertSame([$line->text, true], [$started?->line, $started?->is_running]);

        $this->journal->asSystem(new RecordRunningToolCommand($agent->id, RunningToolChange::finish()));
        $this->assertFalse(AgentResolver::one($agent->id)->resolve()->runningTool?->is_running);

        $this->journal->asSystem(new RecordRunningToolCommand($agent->id, RunningToolChange::clear()));
        $this->assertNull(AgentResolver::one($agent->id)->resolve()->runningTool?->line);
    }
}
