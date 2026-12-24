<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Projects\Commands\WriteFolderFile\WriteFolderFileCommand;
use Domain\Projects\Mcp\Tools\FolderWriteTool;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Illuminate\Support\Facades\File;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(FolderWriteTool::class)]
#[CommandTest(WriteFolderFileCommand::class)]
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

    public function test_a_changed_file_keeps_its_rights(): void
    {
        [, $agent] = $this->agentOnMachine();

        File::put("{$this->machineFolder}/run.sh", 'one');
        File::chmod("{$this->machineFolder}/run.sh", 0750);

        $this->write($agent, [
            'file_path' => 'run.sh',
            'version' => hash('sha256', 'one'),
            'text' => 'two',
        ])->assertOk();

        clearstatcache();

        $this->assertSame('0750', File::chmod("{$this->machineFolder}/run.sh"));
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

    public function test_the_text_can_be_empty(): void
    {
        [, $agent] = $this->agentOnMachine();

        $this->write($agent, [
            'file_path' => 'empty.txt',
            'version' => 'new',
            'text' => '',
        ])->assertOk();

        $this->assertSame('', File::get("{$this->machineFolder}/empty.txt"));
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

    public function test_an_empty_replacement_piece_is_refused_without_overwriting_the_file(): void
    {
        [, $agent] = $this->agentOnMachine();

        File::put("{$this->machineFolder}/a.txt", 'one');

        $this->write($agent, [
            'file_path' => 'a.txt',
            'version' => hash('sha256', 'one'),
            'replace' => '',
            'text' => 'two',
        ])->assertHasErrors([__('projects.refused.folder_file_piece', ['path' => 'a.txt'])]);

        $this->assertSame('one', File::get("{$this->machineFolder}/a.txt"));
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
