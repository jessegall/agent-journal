<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Projects\Mcp\Tools\FolderReadTool;
use Domain\Projects\Mcp\Tools\FolderResultTool;
use Domain\Projects\Mcp\Tools\FolderRunTool;
use Domain\Projects\Mcp\Tools\FolderStopTool;
use Domain\Projects\Mcp\Tools\FolderWriteTool;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(FolderReadTool::class)]
final class FolderReadToolTest extends EngineTestCase
{
    use PlaysFolderMachine;

    public function test_a_file_comes_with_its_version(): void
    {
        [, $agent] = $this->agentOnMachine();

        File::put("{$this->machineFolder}/it's a file.txt", "one\ntwo\n");

        $this->asActor($agent, fn () => JournalServer::tool(FolderReadTool::class, ['file_path' => "it's a file.txt"]))
            ->assertOk()
            ->assertSee(hash('sha256', "one\ntwo\n"))
            ->assertSee('one\ntwo\n');
    }

    public function test_a_missing_file_is_refused(): void
    {
        [, $agent] = $this->agentOnMachine();

        $this->asActor($agent, fn () => JournalServer::tool(FolderReadTool::class, ['file_path' => 'none.txt']))
            ->assertHasErrors([__('projects.refused.folder_file_missing', ['path' => 'none.txt'])]);
    }

    public function test_only_an_agent_in_such_a_folder_has_the_tool(): void
    {
        [, $agent] = $this->agentOnMachine();

        $this->assertTrue($this->asActor($agent, self::isOffered(...)));
        $this->assertFalse($this->asActor($this->newActor(), self::isOffered(...)));
    }

    public function test_the_tools_of_such_a_folder_look_once_whether_the_agent_has_one(): void
    {
        $agent = $this->newActor();
        $tools = [
            new FolderReadTool(),
            new FolderResultTool(),
            new FolderRunTool(),
            new FolderStopTool(),
            new FolderWriteTool(),
        ];

        DB::enableQueryLog();

        $this->asActor($agent, static function () use ($tools): void {
            foreach ($tools as $tool) {
                self::assertFalse($tool->eligibleForRegistration());
            }
        });

        $queries = array_column(DB::getQueryLog(), 'query');
        $reads = array_filter(
            $queries,
            static fn (string $query): bool => str_contains($query, 'project_folder_agents'),
        );

        $this->assertCount(1, $reads);
    }

    /**
     * Whether the actor that asks is offered the tool.
     */
    private static function isOffered(): bool
    {
        return new FolderReadTool()->eligibleForRegistration();
    }
}
