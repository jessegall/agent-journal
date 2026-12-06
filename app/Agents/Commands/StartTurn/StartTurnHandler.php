<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartTurn;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\AdmitSessionProjects\AdmitSessionProjectsCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Resolvers\Sessions\SessionPolicyResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Resolver;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Admits the request on its own session only: a session that ended or is to leave closes it, another live turn makes
 * it wait, and a request that was reserved before resumes the same turn.
 */
#[AtomicChildren('A first turn takes the session\'s projects with it.')]
final readonly class StartTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('request.sessionId'), Lock]
        private AgentSessionResolver $session,

        #[Resolver]
        private ScriptEditorBindingResolver $binding,

        #[Resolve(Resolve::OPTIONAL), Bind('request.id')]
        private SessionTurnResolver $turn,

        #[Resolver]
        private SessionPolicyResolver $policy,

    ) {}

    /**
     * @return Generator<int, AdmitSessionProjectsCommand, mixed, TurnAdmission>
     */
    public function handle(StartTurnCommand $command): Generator
    {
        $session = $this->session->resolve();

        foreach ($this->refusalOf($session) as $refused) {
            return $refused;
        }

        $isNewTurn = ! $this->turn->exists();
        $admission = $this->reserveTurn($command->request, $session);

        if ($isNewTurn && $admission === TurnAdmission::Admitted) {
            yield new AdmitSessionProjectsCommand($session->id);
        }

        return $admission;
    }

    /**
     * Why the session takes no turn now, none when it does.
     *
     * @return Option<TurnAdmission>
     */
    private function refusalOf(AgentSession $session): Option
    {
        if ($session->isDeparting() && $this->binding->currentForAgent($session->agent_id)->optional()->resolve()->isDefined()) {
            return Some::create(TurnAdmission::Busy);
        }

        if ($session->isTakingTurns()) {
            return None::create();
        }

        return Some::create(TurnAdmission::Closed);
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
