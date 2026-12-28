<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Support\WaitingRequests;
use App\Mcp\JournalServer;
use Domain\Projects\Mcp\Tools\FolderWriteTool;
use Domain\Projects\Support\FolderFileWriter;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Illuminate\Support\Facades\File;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderFileWriter::class)]
final class FolderFileWriterTest extends EngineTestCase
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

    public function test_a_write_while_others_wait_for_a_machine_is_refused_and_does_nothing(): void
    {
        [, $agent] = $this->agentOnMachine();

        $waiting = $this->app->make(WaitingRequests::class);

        $write = fn (): TestResponse => $this->write($agent, [
            'file_path' => 'a.txt',
            'version' => 'new',
            'text' => 'of the agent',
        ]);

        $waiting->run(static fn (): Option => $waiting->run($write))->get()->get()
            ->assertHasErrors([__('projects.refused.folder_file_busy', ['path' => 'a.txt'])]);

        $this->assertSame([], File::allFiles($this->machineFolder, true));

        $write()->assertOk();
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
