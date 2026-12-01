<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Docker\Contracts\DockerImage;
use App\Drivers\Values\AgentRun;

/**
 * A program an agent runs as: its Dockerfile holds only the driver's own steps, which go into the base agent
 * Dockerfile at its driver marker; it says how its program runs one message with a model and an effort, and where
 * the program reads its login.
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
     * Where in the container the program reads its account's login, which the account's own file is mounted over.
     */
    public function credentialsFile(): string;
}
