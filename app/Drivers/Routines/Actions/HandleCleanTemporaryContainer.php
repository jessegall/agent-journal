<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionDirection;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;

final readonly class HandleCleanTemporaryContainer
{
    public function __construct(private HandleRemoveOwnedContainer $remover) {}

    public function run(CleanTemporaryContainer $action): ActionResult
    {
        $container = $action->container;
        $entryId = $container->createdBy;

        if ($entryId === null || $container->start->isBoundToSession()) {
            throw RoutineActionFailed::withCode('temporary_container_ownership_changed');
        }

        $remove = RemoveOwnedContainer::from(['container' => $container]);
        $this->remover->run($remove);
        $creator = new ActionIdentity($entryId, ActionDirection::Forward);

        return ActionResult::discharging(null, $creator);
    }
}
