<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Actions\Data\ReadProbeOwner;
use App\Accounts\Routines\ProbeFolder;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\Routines\Actions\InspectTemporaryContainer;
use App\Support\Files\Contracts\FileService;

final readonly class HandleReadProbeOwner
{
    public function __construct(private InspectTemporaryContainer $inspection, private FileService $files) {}

    public function run(ReadProbeOwner $action): ActionResult
    {
        $found = $this->inspection->inspect($action->running->container);

        if ($this->hasProbeFailed($found)) {
            throw RoutineActionFailed::withCode('probe_exit_unsuccessful');
        }

        $file = ProbeFolder::for($action->running->probe)->child('owner');

        if (! $this->files->exists($file)) {
            throw RoutineActionFailed::withCode('probe_owner_unavailable');
        }

        return ActionResult::returned($this->files->stat($file)->ownerId);
    }

    private function hasProbeFailed(ContainerInspection $found): bool
    {
        return ! $found->state->hasExited() || $found->state->exitCode !== 0;
    }
}
