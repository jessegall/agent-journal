<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Drivers\Routines\Actions\Data\CleanTemporaryContainer;
use App\Drivers\Routines\Actions\Data\RemoveOwnedContainer;
use App\Drivers\Routines\Data\ContainerReference;

final readonly class HandleCleanTemporaryContainer
{
    public function __construct(private HandleRemoveOwnedContainer $remover) {}

    public function run(CleanTemporaryContainer $action): ActionResult
    {
        $container = $action->container;
        $entryId = $container->createdBy;

        if ($this->hasNoTemporaryEntry($entryId, $container)) {
            throw RoutineActionFailed::withCode('temporary_container_ownership_changed');
        }

        $remove = RemoveOwnedContainer::from(['container' => $container]);
        $this->remover->run($remove);
        $creator = new ActionIdentity($entryId, ActionDirection::Forward);

        return ActionResult::discharging(null, $creator);
    }

    /** @phpstan-assert-if-false !=null $entryId */
    private function hasNoTemporaryEntry(
        string|null $entryId,
        ContainerReference $container,
    ): bool {
        return $entryId === null || $container->start->isBoundToSession();
    }
}
