<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Drivers\Routines\Actions\Data\AdoptWorkContainer;
use App\Drivers\Routines\Data\WorkHost;

final readonly class HandleAdoptWorkContainer
{
    public function __construct(private HandleFindWorkContainer $finder) {}

    public function run(AdoptWorkContainer $action): ActionResult
    {
        $current = $this->finder->find($action->session);

        if (! $current->isRunning || $current->id !== $action->observed->id
            || $current->generation !== $action->observed->generation) {
            throw RoutineActionFailed::withCode('work_container_changed');
        }

        $host = WorkHost::from(['id' => $current->id, 'generation' => $current->generation, 'createdBy' => null]);

        return ActionResult::returned($host);
    }
}
