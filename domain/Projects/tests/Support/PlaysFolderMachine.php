<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\ArraySharedSignals;

/**
 * Plays the machine of a linked folder: each time a tool waits, it takes the next command and runs it in a real folder.
 */
trait PlaysFolderMachine
{
    use AllowsFolderAgents;

    private string $machineFolder;

    /**
     * Whether the machine is busy, so it takes nothing.
     */
    private bool $isMachineBusy = false;

    /**
     * Whether the machine finds that a command made a repository, and took away what it could have Git run.
     */
    private bool $isMachineGitTamed = false;

    /**
     * An agent in the folder of a project on a machine that is online.
     *
     * @return array{0: Project, 1: Actor}
     */
    private function agentOnMachine(): array
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $agent = $this->newActor();

        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));

        $this->machineFolder = sys_get_temp_dir().'/machine-'.Str::random(8);

        File::ensureDirectoryExists($this->machineFolder);

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->machineFolder));

        $this->runNextCommand($project);

        $this->app->make(ArraySharedSignals::class)->whileWaiting(fn () => $this->runNextCommand($project));

        return [$project, $agent];
    }

    /**
     * The machine takes one command, and runs it to its end.
     */
    private function runNextCommand(Project $project): void
    {
        $digest = ProjectLink::digestOf($this->agentsKeyOf($project));
        $queue = $this->app->make(FolderWorkQueue::class);

        // A busy machine goes on reporting what it prints, which is how the journal knows it is still there.
        if ($this->isMachineBusy) {
            $queue->keepOutput($digest, 'of-the-running-command', '');

            return;
        }

        foreach ($queue->take($digest) as $work) {
            $input = $work->input->map(base64_decode(...))->getOrElse('');
            $result = Process::path($this->machineFolder)->input($input)->run(['sh', '-c', $work->command]);

            $queue->keepOutput($digest, $work->id, $result->output().$result->errorOutput());

            $queue->end($digest, $work->id, (int) $result->exitCode(), isGitTamed: $this->isMachineGitTamed);
        }
    }
}
