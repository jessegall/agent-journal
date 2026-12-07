<?php

declare(strict_types=1);

namespace App\Docker\Pipes;

use App\Bus\Attributes\Yields;
use App\Bus\Contracts\GeneratorPipe;
use App\Bus\Effects\Exceptions\RolledBack;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\CreatedContainer;
use App\Docker\Exceptions\ContainerOwnershipUncertain;
use Generator;

/**
 * Creates the container without starting it; when what follows rolls back, it removes the container again, once it
 * finds it stopped and made by this start.
 */
#[Yields(CreatedContainer::class)]
final readonly class CreateContainer implements GeneratorPipe
{
    public function __construct(private DockerApi $docker, private ContainerOwnership $ownership) {}

    /** @return Generator<int, CreatedContainer, mixed, void> */
    public function handle(ContainerStart $start): Generator
    {
        $id = $this->docker->createContainer($start);
        $container = new Container($id, $start->name);

        try {
            yield new CreatedContainer($container, $start);
        } catch (RolledBack) {
            $this->removeIfOwned($container, $start);
        }
    }

    private function removeIfOwned(Container $container, ContainerStart $start): void
    {
        $found = $this->docker->findContainer($container->id);

        if ($found === null) {
            return;
        }

        if (! $this->isRollbackTarget($found, $container, $start)) {
            throw ContainerOwnershipUncertain::found($container->id);
        }

        $this->docker->removeStopped($container->id);
    }

    private function isRollbackTarget(ContainerInspection $found, Container $container, ContainerStart $start): bool
    {
        return $found->id === $container->id && ! $found->isRunning() && $this->ownership->wasCreatedBy($found, $start);
    }
}
