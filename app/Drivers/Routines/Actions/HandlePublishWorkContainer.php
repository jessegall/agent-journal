<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\RoutineWriter;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\Routines\Actions\Data\PublishWorkContainer;
use App\Drivers\Routines\Data\WorkHost;
use App\Drivers\Routines\WorkContainerPreparation;
use App\Sessions\SessionDriverLock;

final readonly class HandlePublishWorkContainer
{
    public function __construct(
        private SessionDriverLock $locks,
        private RoutineWriter $writer,
        private HandleFindWorkContainer $hosts,
        private WorkContainerPreparation $preparation,
    ) {}

    public function run(PublishWorkContainer $action): ActionResult
    {
        $host = $this->locks->within($action->session->sessionId, fn () => $this->publish($action));

        if ($host->createdBy === null) {
            return ActionResult::returned($host);
        }

        return ActionResult::discharging($host, new ActionIdentity($host->createdBy, ActionDirection::Forward));
    }

    private function publish(PublishWorkContainer $action): WorkHost
    {
        $found = $this->hosts->inspectOwned($action->host->id, $action->session);

        if ($this->hasNoRunningContainer($found)) {
            throw RoutineActionFailed::withCode('work_container_changed');
        }

        return $this->writer->write(fn () => $this->publishOnWriter($action));
    }

    private function publishOnWriter(PublishWorkContainer $action): WorkHost
    {
        $session = $this->preparation->session($action->session);
        $host = $action->host;

        if (! $session->publishWorkContainer($host->id, $host->generation)) {
            throw RoutineActionFailed::withCode('work_container_changed');
        }

        return WorkHost::from([
            'id' => $host->id,
            'generation' => $session->work_container_generation,
            'createdBy' => $host->createdBy,
        ]);
    }

    /** @phpstan-assert-if-false !=null $found */
    private function hasNoRunningContainer(ContainerInspection|null $found = null): bool
    {
        return $found === null || ! $found->isRunning();
    }
}
