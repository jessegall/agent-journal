<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Project\ProjectService;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;

/**
 * Admits the request on its own session only: a session that ended or is to leave closes it, another live turn makes
 * it wait, and a request that was reserved before is never run twice.
 */
final readonly class StartTurnHandler implements CommandHandler
{
    public function __construct(private ProjectService $projects) {}

    public function handle(StartTurnCommand $command): TurnAdmission
    {
        $request = $command->request;
        $session = AgentSession::findLockedForUpdate($request->sessionId);

        if (! $session->isActive() || $session->departure_requested_at !== null) {
            return TurnAdmission::Closed;
        }

        $earlier = SessionTurn::findOfRequest($request->id);
        $turn = $earlier ?? SessionTurn::create($request);

        if ($turn === null) {
            return TurnAdmission::Busy;
        }

        if ($earlier !== null || $turn->status !== SessionTurnStatus::Reserved) {
            return TurnAdmission::Closed;
        }

        foreach ($request->originKeys as $originKey) {
            TurnOriginReceipt::create($turn, $originKey);
        }

        $session->startTurn();
        $this->projects->admit($session);

        return TurnAdmission::Admitted;
    }
}
