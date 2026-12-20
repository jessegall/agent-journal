<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Projects\Mcp\Tools\FolderWriteTool;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Illuminate\Support\Facades\File;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(FolderWriteTool::class)]
final class FolderWriteToolTest extends EngineTestCase
{
    use PlaysFolderMachine;

    public function test_a_new_file_is_written_and_a_piece_replaced(): void
    {
        [, $agent] = $this->agentOnMachine();

        $this->write($agent, [
            'file_path' => 'src/a.txt',
            'version' => 'new',
            'text' => "one\ntwo\n",
        ])->assertOk();

        $this->write($agent, [
            'file_path' => 'src/a.txt',
            'version' => hash('sha256', "one\ntwo\n"),
            'replace' => 'two',
            'text' => 'three',
        ])->assertOk()->assertSee(hash('sha256', "one\nthree\n"));

        $this->assertSame("one\nthree\n", File::get("{$this->machineFolder}/src/a.txt"));
        $this->assertCount(1, File::allFiles($this->machineFolder, true));
    }

    public function test_a_file_the_user_changed_meanwhile_stays_as_it_is(): void
    {
        [, $agent] = $this->agentOnMachine();

        File::put("{$this->machineFolder}/a.txt", 'of the user');

        $refusal = __('projects.refused.folder_file_changed', ['path' => 'a.txt']);

        $this->write($agent, [
            'file_path' => 'a.txt',
            'version' => hash('sha256', 'older'),
            'text' => 'of the agent',
        ])
            ->assertHasErrors([$refusal]);

        $this->write($agent, [
            'file_path' => 'a.txt',
            'version' => 'new',
            'text' => 'of the agent',
        ])
            ->assertHasErrors([$refusal]);

        $this->assertSame('of the user', File::get("{$this->machineFolder}/a.txt"));
        $this->assertCount(1, File::allFiles($this->machineFolder, true));
    }

    public function test_a_piece_that_is_there_twice_is_refused(): void
    {
        [, $agent] = $this->agentOnMachine();

        File::put("{$this->machineFolder}/a.txt", 'one one');

        $this->write($agent, [
            'file_path' => 'a.txt',
            'version' => hash('sha256', 'one one'),
            'replace' => 'one',
            'text' => 'two',
        ])->assertHasErrors([__('projects.refused.folder_file_piece', ['path' => 'a.txt'])]);
    }

    /**
     * Writes with the tool as the agent.
     *
     * @param  Actor  $agent
     * @param  array<string, string>  $arguments
     * @return TestResponse
     */
    private function write(Actor $agent, array $arguments): TestResponse
    {
        return $this->asActor($agent, fn () => JournalServer::tool(FolderWriteTool::class, $arguments));
    }
}
