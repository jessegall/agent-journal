<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions;

use App\Docker\Contracts\DockerApi;
use App\Drivers\Routines\Actions\InspectTemporaryContainer;
use App\Projects\Contracts\ProjectCloneAccess;
use App\Projects\Data\CloneProgressData;
use App\Projects\Project\Routines\Data\ProjectProgress;
use App\Projects\Project\Routines\Data\RunningProjectCommand;

final readonly class InspectProjectProgress
{
    public function __construct(
        private DockerApi $docker,
        private InspectTemporaryContainer $inspection,
        private ProjectCloneAccess $clones,
    ) {}

    public function inspect(RunningProjectCommand $running): ProjectProgress
    {
        $container = $running->container;
        $found = $this->inspection->findOwned($container);
        $canObserve = $found !== null && $this->shouldObserve($running);
        $isFollowing = $canObserve && $found->isRunning();
        $progress = null;

        if ($canObserve) {
            $progress = $this->progress($running);
        }

        return ProjectProgress::from([
            'containerId' => $container->id,
            'isFollowing' => $isFollowing,
            'progress' => $progress,
        ]);
    }

    private function shouldObserve(RunningProjectCommand $running): bool
    {
        $command = $running->command;
        $generation = $command->credentialGeneration;

        return $generation === null || $this->clones->isActive($command->operationId, $generation);
    }

    private function progress(RunningProjectCommand $running): CloneProgressData|null
    {
        if (! $running->command->isClone()) {
            return null;
        }

        $output = $this->docker->recentLogs($running->container->id, 5);

        $progressCount = preg_match_all('/^PROGRESS ([0-9]{1,3}) ([0-9.]+ [KMG]?i?B)$/m', $output, $matches);
        $hasNoProgress = $progressCount === 0;

        if ($hasNoProgress) {
            return null;
        }

        return CloneProgressData::from(['percent' => (int) end($matches[1]), 'received' => (string) end($matches[2])]);
    }
}
