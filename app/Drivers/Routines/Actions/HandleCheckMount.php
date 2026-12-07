<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Exceptions\MountsRefused;
use App\Drivers\Routines\Actions\Data\CheckMount;
use App\Drivers\Routines\Data\ContainerReference;

final readonly class HandleCheckMount
{
    public function __construct(private DockerApi $docker) {}

    public function run(CheckMount $action): ActionResult
    {
        $this->assertMount($action->container);

        return ActionResult::returned(null);
    }

    private function assertMount(ContainerReference $container): void
    {
        $start = $container->start->transport();
        $reported = $this->docker->findContainer($container->id);

        if ($this->hasNoMatchingContainer($reported, $container, $start)) {
            throw RoutineActionFailed::withCode('container_mounts_changed');
        }

        try {
            $start->assertMounts(new Container($container->id, $start->name), $reported);
        } catch (MountsRefused $failure) {
            throw RoutineActionFailed::withCode('container_mounts_changed', $failure);
        }
    }

    /** @phpstan-assert-if-false !=null $reported */
    private function hasNoMatchingContainer(
        ContainerInspection|null $reported,
        ContainerReference $container,
        ContainerStart $start,
    ): bool {
        return $reported === null || $reported->id !== $container->id || ! $reported->matchesStart($start->digest());
    }
}
