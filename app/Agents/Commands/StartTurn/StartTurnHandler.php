<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Project\ProjectService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;

/**
 * Admits the request on its own session only: a session that ended or is to leave closes it, another live turn makes
 * it wait, and a request that was reserved before resumes the same turn.
 */
final readonly class StartTurnHandler implements CommandHandler
{
    public function __construct(private ProjectService $projects) {}

    public function handle(StartTurnCommand $command): TurnAdmission
    {
        $request = $command->request;
        $session = AgentSessionResolver::forUpdate($request->sessionId)->locked()->one()->resolve();

        if ($session->isDeparting() && ScriptEditorBindingResolver::currentForAgent($session->agent_id)->optional()->resolve()->getOrElse(null) !== null) {
            return TurnAdmission::Busy;
        }

        if (! $session->isTakingTurns()) {
            return TurnAdmission::Closed;
        }

        return $this->reserveTurn($request, $session);
    }

    private function reserveTurn(TurnRequest $request, AgentSession $session): TurnAdmission
    {
        $earlier = SessionTurnResolver::ofRequest($request->id)->optional()->resolve()->getOrElse(null);
        $turn = $earlier ?? SessionTurn::create($request);

        if ($turn === null) {
            return TurnAdmission::Busy;
        }

        if ($turn->session_id !== $session->id || $turn->status !== SessionTurnStatus::Reserved) {
            return TurnAdmission::Closed;
        }

        if ($earlier !== null) {
            return TurnAdmission::Admitted;
        }

        foreach ($request->originKeys as $originKey) {
            TurnOriginReceipt::create($turn, $originKey);
        }

        $session->startTurn();
        $this->projects->admit($session);

        return TurnAdmission::Admitted;
    }
}
