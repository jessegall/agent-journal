<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartTurn;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Project\ProjectService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Resolvers\Sessions\SessionPolicyResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(AgentSession::class, [
    new IdScope(new EntryValue('command.request.sessionId')),
])]

#[Scoped(SessionTurn::class, [
    new IdScope(new EntryValue('command.request.id')),
])]

// ----------[ Class ]----------

/**
 * Admits the request on its own session only: a session that ended or is to leave closes it, another live turn makes
 * it wait, and a request that was reserved before resumes the same turn.
 */
final readonly class StartTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private AgentSessionResolver $session,

        #[Resolver]
        private ScriptEditorBindingResolver $binding,

        #[ResolvesAs(ModelResolver::OPTION)]
        private SessionTurnResolver $turn,

        #[Resolver]
        private SessionPolicyResolver $policy,

        // ----------[ Dependencies ]----------

        private ProjectService $projects,

    ) {}

    public function handle(StartTurnCommand $command): TurnAdmission
    {
        $request = $command->request;
        $session = $this->session->resolve();

        if ($session->isDeparting() && $this->binding->currentForAgent($session->agent_id)->optional()->resolve()->isDefined()) {
            return TurnAdmission::Busy;
        }

        if (! $session->isTakingTurns()) {
            return TurnAdmission::Closed;
        }

        return $this->reserveTurn($request, $session);
    }

    private function reserveTurn(TurnRequest $request, AgentSession $session): TurnAdmission
    {
        $earlier = $this->turn->resolve();
        $turn = $earlier->getOrCall(fn () => $this->newTurn($request));

        if ($turn === null) {
            return TurnAdmission::Busy;
        }

        if ($turn->session_id !== $session->id || $turn->status !== SessionTurnStatus::Reserved) {
            return TurnAdmission::Closed;
        }

        if ($earlier->isDefined()) {
            return TurnAdmission::Admitted;
        }

        foreach ($request->originKeys as $originKey) {
            TurnOriginReceipt::create($turn, $originKey);
        }

        $session->startTurn();
        $this->projects->admit($session);

        return TurnAdmission::Admitted;
    }

    /**
     * A new turn for the request, once the session's policy is known to be frozen.
     *
     * @throws StartRefused when the session started before its policy was frozen
     */
    private function newTurn(TurnRequest $request): SessionTurn|null
    {
        $this->policy->frozenFor($request->sessionId)->resolve();

        return SessionTurn::create($request);
    }
}
