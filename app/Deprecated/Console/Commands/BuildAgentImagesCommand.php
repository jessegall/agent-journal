<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Deprecated\Drivers\AgentImageService;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Projects\Project\ProjectFolderService;
use Illuminate\Console\Command;

/**
 * Builds every image the agent daemon runs, each driver's agent image and the folder manager's, after an install or
 * an update, so the first sign-in, session or project folder finds it ready instead of building it while it waits.
 *
 * @deprecated
 */
final class BuildAgentImagesCommand extends Command
{
    protected $signature = 'agents:build-images';

    protected $description = 'Build every image the agent daemon runs';

    /**
     * @throws ImageBuildFailed
     */
    public function handle(
        DriverService $drivers,
        AgentImageService $images,
        DockerService $docker,
        ProjectFolderService $folders,
    ): int {
        foreach ($drivers->containerDrivers() as $driver) {
            $this->line("Building the agent image of {$driver->name()}");
            $docker->buildImage($images->prepare($driver));
        }

        $this->line('Building the folder manager image');
        $folders->buildProjectImage();

        return self::SUCCESS;
    }
}
