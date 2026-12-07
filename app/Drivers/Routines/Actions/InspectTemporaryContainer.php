<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\RoutineContainerOwnership;

final readonly class InspectTemporaryContainer
{
    public function __construct(
        private DockerApi $docker,
        private ContainerOwnership $ownership,
        private RoutineContainerOwnership $routines,
    ) {}

    public function inspect(ContainerReference $container): ContainerInspection
    {
        $found = $this->findOwned($container);

        if ($found === null) {
            throw RoutineActionFailed::withCode('temporary_container_ownership_unavailable');
        }

        return $found;
    }

    public function findOwned(ContainerReference $container): ContainerInspection|null
    {
        $entryId = $container->createdBy;

        if ($this->hasNoVerifiedEntry($entryId)) {
            return null;
        }

        $found = $this->docker->findContainer($container->id);
        $creator = new ActionIdentity($entryId, ActionDirection::Forward);

        if ($this->hasNoMatchingTemporaryContainer($found, $container, $creator)) {
            return null;
        }

        return $found;
    }

    private function matches(ContainerInspection $found, ContainerReference $container, ActionIdentity $creator): bool
    {
        return $found->id === $container->id && $this->routines->matches($found, $creator)
            && $found->matchesStart($container->digest());
    }

    /** @phpstan-assert-if-false !=null $entryId */
    private function hasNoVerifiedEntry(string|null $entryId = null): bool
    {
        return $entryId === null || ! $this->ownership->isVerified();
    }

    /** @phpstan-assert-if-false !=null $found */
    private function hasNoMatchingTemporaryContainer(
        \App\Docker\Dtos\ContainerInspection|null $found,
        \App\Drivers\Routines\Data\ContainerReference $container,
        \App\Bus\Routines\ActionIdentity $creator,
    ): bool
    {
        return $found === null || ! $this->matches($found, $container, $creator);
    }
}
