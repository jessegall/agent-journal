<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Drivers\Routines\Actions\Data\RemoveWorkContainer;
use App\Drivers\Routines\Data\WorkHost;
use App\Drivers\Routines\WorkContainerPreparation;
use App\Sessions\SessionDriverLock;

final readonly class HandleRemoveWorkContainer
{
    public function __construct(
        private SessionDriverLock $locks,
        private RemoveVerifiedContainer $remover,
        private HandleFindWorkContainer $finder,
        private WorkContainerPreparation $preparation,
    ) {}

    public function run(RemoveWorkContainer $action): ActionResult
    {
        $this->locks->within($action->session->sessionId, fn () => $this->remove($action));

        return ActionResult::returned(null);
    }

    private function remove(RemoveWorkContainer $action): void
    {
        $session = $this->preparation->read($action->session)->getOrElse(null);
        $host = $action->host;

        if ($this->hasNoEndedContainerOwner($session, $host)) {
            return;
        }

        $removed = $this->remover->remove(
            $session->id,
            fn () => $this->finder->inspectOwned($host->id, $action->session),
        );

        if (! $removed) {
            throw RoutineActionFailed::withCode('work_container_stop_uncertain');
        }
    }

    /** @phpstan-assert-if-false !=null $session */
    private function hasNoEndedContainerOwner(
        AgentSession|null $session,
        WorkHost $host,
    ): bool {
        return $session === null || ! $session->hasEnded() || $session->work_container_id !== $host->id
            || $session->work_container_generation !== $host->generation;
    }
}
