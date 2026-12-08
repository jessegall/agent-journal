<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Drivers\Routines\Actions\Data\PlanWorkContainer;
use App\Drivers\Routines\Concerns\HoldsExportStartLock;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Drivers\Routines\WorkContainerPreparation;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Sessions\SessionDriverLock;
use App\Support\Files\Contracts\FileService;

final readonly class HandlePlanWorkContainer
{
    use HoldsExportStartLock;

    public function __construct(
        private SessionDriverLock $locks,
        private FileService $files,
        private WorkContainerPreparation $preparation,
    ) {}

    public function run(PlanWorkContainer $action): ActionResult
    {
        $input = $action->session;
        $stored = $this->locks->within($input->sessionId, fn () => $this->withExports($input));

        return ActionResult::returned($stored);
    }

    private function withExports(SessionInput $input): StoredContainerStart
    {
        try {
            return $this->withExportLock(fn () => $this->plan($input));
        } catch (ProjectFolderRefused $refusal) {
            throw RoutineActionFailed::withCode('work_container_plan_changed', $refusal);
        }
    }

    private function plan(SessionInput $input): StoredContainerStart
    {
        $session = $this->preparation->session($input);

        if (! $session->isTakingTurns()) {
            throw RoutineActionFailed::withCode('session_ended');
        }

        $start = $this->preparation->describe($session);

        return StoredContainerStart::fromTransport($start);
    }
}
