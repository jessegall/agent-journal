<?php

declare(strict_types=1);

namespace App\Drivers\Pipes;

use App\Bus\Contracts\Pipe;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerPlan;
use App\Drivers\AgentImageService;

final readonly class PrepareAgentContainer implements Pipe
{
    public function __construct(
        private DockerApi $docker,
        private AgentImageService $images,
        private ContainerOwnership $ownership,
    ) {}

    public function handle(AgentContainerPlan $plan): ContainerStart
    {
        $plan->turn->assertContainerStart($plan->start->digest());
        $image = $this->images->prepare($plan->driver);
        $this->docker->buildImage($image);

        return $this->ownership->mark($plan->start);
    }
}
