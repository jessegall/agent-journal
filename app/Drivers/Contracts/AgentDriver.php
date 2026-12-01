<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Docker\Contracts\DockerImage;
use App\Drivers\Values\AgentRun;

/**
 * A program an agent runs as: its Dockerfile holds only the driver's own steps, which go into the base agent
 * Dockerfile at its driver marker, and it says how its program runs one message with a model and an effort.
 */
interface AgentDriver extends DockerImage
{
    /**
     * The command line that runs the program on the run's message, with its model and effort.
     *
     * @return list<string>
     */
    public function command(AgentRun $run): array;

    /**
     * The environment the program needs for the run, such as its account's credential.
     *
     * @return array<string, string>
     */
    public function environment(AgentRun $run): array;
}
