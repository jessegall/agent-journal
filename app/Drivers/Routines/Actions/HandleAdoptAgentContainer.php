<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Drivers\Routines\Actions\Data\AdoptAgentContainer;

final readonly class HandleAdoptAgentContainer
{
    public function run(AdoptAgentContainer $action): ActionResult
    {
        $container = $action->observation->container;

        if ($container === null) {
            throw RoutineActionFailed::withCode('adopted_container_unavailable');
        }

        return ActionResult::returned($container);
    }
}
