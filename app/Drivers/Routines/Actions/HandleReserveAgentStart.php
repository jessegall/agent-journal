<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Agents\Commands\ClaimTurnStart\ClaimTurnStartCommand;
use App\Agents\Exceptions\ProfileRefused;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Drivers\AgentContainerService;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Drivers\Routines\Actions\Data\ReserveAgentStart;
use App\Drivers\Routines\Data\AgentStartPlan;
use App\Drivers\Routines\Data\TurnInput;
use App\Drivers\Routines\TurnContainerPreparation;
use App\Drivers\Routines\TurnStartCommandBus;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;

final readonly class HandleReserveAgentStart
{
    public function __construct(
        private SessionDriverLock $locks,
        private AgentContainerService $containers,
        private TurnContainerPreparation $preparation,
        private JournalCommandDispatcher $bus,
        private TurnStartCommandBus $commands,
    ) {}

    public function run(ReserveAgentStart $action, ActionIdentity $identity): ActionResult
    {
        try {
            $plan = $this->locks->within(
                $action->turn->sessionId,
                fn () => $this->reserveWithExports($action->turn, $identity),
            );
        } catch (ProfileRefused|ProjectFolderRefused $failure) {
            throw RoutineActionFailed::withCode('turn_preparation_refused', $failure);
        }

        return ActionResult::returned($plan);
    }

    private function reserveWithExports(TurnInput $input, ActionIdentity $identity): AgentStartPlan
    {
        return $this->containers->withExportLock(fn () => $this->prepare($input, $identity));
    }

    private function prepare(TurnInput $input, ActionIdentity $identity): AgentStartPlan
    {
        $claimed = $this->bus->runAsJournal(
            CommandEntry::DriverWorker,
            'claim reserved turn',
            new ClaimTurnStartCommand($input->sessionId, $input->turnId),
        );

        if ($claimed->getOrElse(false) !== true) {
            throw RoutineActionFailed::withCode('turn_no_longer_reserved');
        }

        $records = $this->preparation->read($input);
        $turn = $records->turnOf($input->turnId)->getOrThrow(RoutineActionFailed::withCode('turn_unavailable'));
        $session = $records->session()->getOrThrow(RoutineActionFailed::withCode('session_unavailable'));
        $start = $this->preparation->start($session, $turn);
        $digest = $start->digest();
        $reserve = new ReserveContainerStartCommand($turn->session_id, $turn->id, $digest);
        $canCreate = $this->commands->decide($reserve, $identity);

        if ($this->hasChangedReservedStart($canCreate, $turn, $digest)) {
            throw RoutineActionFailed::withCode('turn_reservation_unavailable');
        }

        $stored = $this->preparation->store($start, $turn);

        return AgentStartPlan::from(['turn' => $input, 'start' => $stored, 'canCreate' => $canCreate]);
    }

    private function hasChangedReservedStart(
        bool $canCreate,
        SessionTurn $turn,
        string $digest,
    ): bool {
        return ! $canCreate && $turn->container_start_digest !== $digest;
    }
}
