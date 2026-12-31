<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Projects\Mcp\Tools\FolderRunTool;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderRunTool::class)]
final class FolderRunToolTest extends EngineTestCase
{
    use PlaysFolderMachine;

    public function test_a_command_gives_its_output_and_its_exit_code(): void
    {
        [, $agent] = $this->agentOnMachine();

        File::put("{$this->machineFolder}/a.txt", 'here');

        $this->asActor($agent, fn () => JournalServer::tool(FolderRunTool::class, ['line' => 'ls; exit 3']))
            ->assertOk()
            ->assertSee('a.txt')
            ->assertSee('","exit_code":3,"output":"');
    }

    public function test_a_command_that_made_a_repository_is_told_what_was_taken_from_it(): void
    {
        [, $agent] = $this->agentOnMachine();

        $note = __('projects.mcp.tools.folder_run.git_tamed');

        $this->asActor($agent, fn () => JournalServer::tool(FolderRunTool::class, ['line' => 'true']))
            ->assertDontSee($note);

        $this->isMachineGitTamed = true;

        $this->asActor($agent, fn () => JournalServer::tool(FolderRunTool::class, ['line' => 'git init new']))
            ->assertSee($note);
    }

    public function test_a_machine_that_is_offline_is_refused_at_once(): void
    {
        [, $agent] = $this->agentOnMachine();

        $this->travel(1)->minutes();

        $this->asActor($agent, fn () => JournalServer::tool(FolderRunTool::class, ['line' => 'ls']))
            ->assertHasErrors([__('projects.refused.machine_offline')]);
    }
}
