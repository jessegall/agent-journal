<?php

declare(strict_types=1);

namespace App\Docker\Pipes;

use App\Bus\Attributes\Yields;
use App\Bus\Contracts\GeneratorPipe;
use App\Bus\Effects\Exceptions\RolledBack;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\CreatedContainer;
use Generator;

/**
 * Starts the created container; when what follows rolls back, it stops the container again.
 */
#[Yields(Container::class)]
final readonly class StartContainer implements GeneratorPipe
{
    public function __construct(private DockerApi $docker) {}

    /** @return Generator<int, Container, mixed, void> */
    public function handle(CreatedContainer $created): Generator
    {
        $this->docker->startContainer($created->container->id);

        try {
            yield $created->container;
        } catch (RolledBack) {
            $this->docker->stopContainer($created->container->id);
        }
    }
}
