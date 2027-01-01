<?php

declare(strict_types=1);

namespace Domain\Demos\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Enums\DemoStopReason;
use Domain\Demos\Jobs\InstallDemoRuntime;
use Domain\Demos\Models\Demo;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Events\ProjectDockerAccessChanged;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Fetches the demo image once a project allows Docker, and stops its demos once it does not.
 */
final readonly class ApplyDockerAccessToDemos
{
    public function __construct(private ProjectsApi $projects, private CommandBus $commands, private Dispatcher $jobs) {}

    public function handle(ProjectDockerAccessChanged $event): void
    {
        foreach ($this->projects->findById($event->projectId) as $project) {
            if ($project->isDockerAllowed) {
                $this->jobs->dispatch(new InstallDemoRuntime());

                return;
            }

            foreach (Demo::liveIdsOfProject($event->projectId) as $demoId) {
                $this->commands->dispatch(new StopDemoCommand($demoId, DemoStopReason::DockerDisabled));
            }
        }
    }
}
