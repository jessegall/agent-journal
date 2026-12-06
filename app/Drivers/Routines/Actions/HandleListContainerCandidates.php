<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerSummary;

final readonly class HandleListContainerCandidates
{
    public function __construct(private DockerApi $docker) {}

    /**
     * @return list<ContainerSummary>
     */
    public function run(): array
    {
        return $this->docker->listContainers();
    }
}
