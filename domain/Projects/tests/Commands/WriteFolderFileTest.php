<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Projects\Commands\WriteFolderFile\WriteFolderFileCommand;
use Domain\Projects\Mcp\Tools\FolderWriteTool;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Illuminate\Support\Facades\File;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteFolderFileCommand::class)]
final class WriteFolderFileTest extends EngineTestCase
{
    use PlaysFolderMachine;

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
