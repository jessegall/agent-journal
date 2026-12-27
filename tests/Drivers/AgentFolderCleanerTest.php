<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentFolderCleaner;
use App\Drivers\DockerDriverLauncher;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Shell\Commands\PruneProcesses\PruneProcessesCommand;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(AgentFolderCleaner::class)]
final class AgentFolderCleanerTest extends AgentContainerTestCase
{
    public function test_the_folder_of_a_turn_goes_at_the_next_one_and_that_of_an_open_driver_stays(): void
    {
        $actorId = $this->workingAgent();
        $ended = $this->turnFoldersOf($actorId)[0];

        File::copyDirectory($ended, $open = dirname($ended).'/01jopendriveraaaaaaaaaaaaa');
        File::put("{$open}/provider.group", '1');

        $this->startContainerOf($actorId);

        $folders = $this->turnFoldersOf($actorId);

        $this->assertCount(2, $folders);
        $this->assertContains($open, $folders);
        $this->assertNotContains($ended, $folders);
        $this->assertDirectoryExists(dirname($ended).'/processes');
    }

    public function test_the_folders_of_all_turns_go_with_the_container(): void
    {
        $actorId = $this->workingAgent();

        File::put($this->turnFoldersOf($actorId)[0].'/provider.group', '1');

        $this->app->make(DockerDriverLauncher::class)->stopAgentContainer($actorId);

        $this->assertSame([], $this->turnFoldersOf($actorId));
    }

    public function test_the_files_of_a_process_go_with_its_record(): void
    {
        $this->workingAgent();

        $gone = $this->startProcess('npm test');
        $running = $this->startProcess('npm run build');

        foreach ([$gone, $running] as $process) {
            $this->markStarted($process);
            $this->writeOutput($process, 'what it printed');
        }

        $this->recordEnd($gone);
        $this->dispatch(new PruneProcessesCommand([$gone->id]));

        $folder = new AgentContainer($gone->actorId)->processesFolderIn(
            config()->string('journal.accounts.driver_stdio_root'),
        );

        $names = array_map(basename(...), (array) File::glob("{$folder}/*.*"));

        $this->assertEqualsCanonicalizing(["{$running->id}.log", "{$running->id}.group"], $names);
    }

    /**
     * The folders of the agent's turns.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function turnFoldersOf(string $actorId): array
    {
        $folder = new AgentContainer($actorId)->sharedFolderIn(config()->string('journal.accounts.driver_stdio_root'));

        return array_values(array_filter(
            File::directories($folder),
            static fn (string $path): bool => basename($path) !== AgentContainer::PROCESSES,
        ));
    }
}
