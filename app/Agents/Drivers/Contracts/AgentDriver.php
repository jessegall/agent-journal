<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Contracts;

use App\Docker\Contracts\DockerImage;

/**
 * A program an agent runs as, such as Claude Code: its Dockerfile holds only the driver's own steps, which go into the
 * base agent Dockerfile at its driver marker.
 */
interface AgentDriver extends DockerImage {}
