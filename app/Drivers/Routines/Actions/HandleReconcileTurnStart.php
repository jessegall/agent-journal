<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Exceptions\RoutineReceiptUncertain;
use App\Docker\Contracts\DockerApi;
use App\Drivers\AgentContainerLabel;
use App\Drivers\Routines\Actions\Data\ReconcileTurnStart;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\TurnContainerPreparation;
use App\Drivers\Routines\TurnStartCommandBus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;

final readonly class HandleReconcileTurnStart
{
    public function __construct(
        private DockerApi $docker,
        private SessionDriverLock $locks,
        private TurnContainerPreparation $preparation,
        private TurnStartCommandBus $commands,
        private JournalCommandDispatcher $bus,
    ) {}

    public function run(ReconcileTurnStart $action, ActionIdentity $identity): ActionResult
    {
        return $this->locks->within($action->turn->sessionId, fn () => $this->reconcile($action, $identity));
    }

    private function reconcile(ReconcileTurnStart $action, ActionIdentity $identity): ActionResult
    {
        $owner = $this->preparation->read($action->turn);
        $turn = $owner->turnOf($action->turn->turnId)->getOrElse(null);

        if ($turn === null) {
            throw RoutineActionFailed::withCode('turn_unavailable');
        }

        $container = $action->container;

        if ($container !== null && $turn->container_id === $container->id) {
            return $this->recover($turn, $container, $identity);
        }

        if ($turn->prompt_accepted_at === null && $turn->container_id === null) {
            $this->bus->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand($turn->session_id, $turn->id));

            return ActionResult::returned(null);
        }

        throw RoutineReceiptUncertain::forAction($identity);
    }

    private function recover(
        SessionTurn $turn,
        ContainerReference $container,
        ActionIdentity $identity,
    ): ActionResult {
        $found = $this->docker->findContainer($container->id);

        if ($found === null || $found->id !== $container->id || ! $found->hasLabel(AgentContainerLabel::TURN_LABEL, $turn->id)
            || ! $found->hasLabel(AgentContainerLabel::SESSION_LABEL, $turn->session_id)) {
            throw RoutineReceiptUncertain::forAction($identity);
        }

        if ($found->isRunning() || $found->state->hasExited() || $turn->prompt_accepted_at !== null) {
            $confirm = new ConfirmTurnStartCommand($turn->session_id, $turn->id, $container->id);
            $this->commands->decide($confirm, $identity);

            return ActionResult::returned($container);
        }

        if ($turn->start_claimed_at !== null) {
            throw RoutineReceiptUncertain::forAction($identity);
        }

        $this->bus->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand($turn->session_id, $turn->id));

        throw RoutineActionFailed::withCode('turn_start_refused');
    }
}
