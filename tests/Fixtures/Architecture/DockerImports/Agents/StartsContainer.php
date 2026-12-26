<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\DockerImports\Agents;

use App\Engine\Docker\Contracts\DockerService;

/**
 * An agents class that reaches for Docker itself, which the docker-imports test must find.
 */
final readonly class StartsContainer
{
    public function __construct(public DockerService $docker) {}
}
