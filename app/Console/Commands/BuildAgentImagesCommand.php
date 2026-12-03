<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Docker\Contracts\DockerService;
use App\Docker\Exceptions\ImageBuildFailed;
use App\Drivers\AgentImageService;
use App\Drivers\DriverService;
use Illuminate\Console\Command;

/**
 * Builds every driver's agent image in the agent daemon after an install or an update, so the first sign-in and the
 * first session find it ready instead of building it while they wait.
 */
final class BuildAgentImagesCommand extends Command
{
    protected $signature = 'agents:build-images';

    protected $description = 'Build the agent image of every driver';

    /**
     * @throws ImageBuildFailed
     */
    public function handle(DriverService $drivers, AgentImageService $images, DockerService $docker): int
    {
        foreach ($drivers->all() as $driver) {
            $this->line("Building the agent image of {$driver->name()}");
            $docker->buildImage($images->prepare($driver));
        }

        return self::SUCCESS;
    }
}
