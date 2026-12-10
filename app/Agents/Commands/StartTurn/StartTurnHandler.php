<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartTurn;

use App\Agents\Commands\StartAgentSessionTurn\StartAgentSessionTurnCommand;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\AdmitSessionProjects\AdmitSessionProjectsCommand;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Atomic]

/**
 * Admits the request on its own session only: a session that ended or is to leave closes it, another live turn makes
 * it wait, and a request that was reserved before resumes the same turn.
 */
final readonly class StartTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('request.sessionId'), Lock]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, StartAgentSessionTurnCommand|AdmitSessionProjectsCommand, mixed, TurnAdmission>
     */
    public function handle(StartTurnCommand $command): Generator
    {
        $session = $this->session->resolve();

        foreach ($this->refusalOf($session) as $refused) {
            return $refused;
        }

        $request = $command->request;

        $isNewTurn = $session->turnOf($request->id)->isEmpty();
        $admission = $this->reserveTurn($request, $session);

        if ($this->hasNewAdmittedTurn($isNewTurn, $admission)) {
            yield new StartAgentSessionTurnCommand($session->id);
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
        if ($this->hasEditorToStop($session)) {
            return Some::create(TurnAdmission::Busy);
        }

        if ($session->isTakingTurns()) {
            return None::create();
        }

        return Some::create(TurnAdmission::Closed);
    }

    private function reserveTurn(TurnRequest $request, AgentSession $session): TurnAdmission
    {
        $existingTurn = $session->turnOf($request->id);

        if ($this->isBusyWithAnotherTurn($existingTurn, $session)) {
            return TurnAdmission::Busy;
        }

        $turn = $existingTurn->getOrCall(fn () => $this->newTurn($request, $session));

        if (! $turn->isReserved()) {
            return TurnAdmission::Closed;
        }

        if ($existingTurn->isDefined()) {
            return TurnAdmission::Admitted;
        }

        foreach (array_unique($request->originKeys) as $originKey) {
            $turn->createTurnOriginReceipt($originKey);
        }

        return TurnAdmission::Admitted;
    }

    /**
     * A new turn for the request, once the session's policy is known to be frozen.
     *
     * @throws StartRefused when the session started before its policy was frozen
     */
    private function newTurn(TurnRequest $request, AgentSession $session): SessionTurn
    {
        $session->assertPolicyFrozen();

        return $session->createSessionTurn($request);
    }

    /**
     * Whether the request has no turn yet while the session runs or holds another one.
     *
     * @param  Option<SessionTurn>  $existingTurn
     */
    private function isBusyWithAnotherTurn(Option $existingTurn, AgentSession $session): bool
    {
        return $existingTurn->isEmpty() && $session->liveTurn !== null;
    }

    private function hasNewAdmittedTurn(bool $isNewTurn, TurnAdmission $admission): bool
    {
        return $isNewTurn && $admission === TurnAdmission::Admitted;
    }

    private function hasEditorToStop(AgentSession $session): bool
    {
        if (! $session->isDeparting()) {
            return false;
        }

        $agent = AgentResolver::one($session->agent_id)->resolve();

        return $agent->editor_inbox->isDefined();
    }
}
