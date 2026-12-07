<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartTurn;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\ScriptEditorBinding;
use App\Projects\Commands\AdmitSessionProjects\AdmitSessionProjectsCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Scopes ]----------

#[Scoped(ScriptEditorBinding::class, [
    new PredicateScope('current'),
    new PredicateScope('ofAgent', new Bind('request.agentId')),
])]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Admits the request on its own session only: a session that ended or is to leave closes it, another live turn makes
 * it wait, and a request that was reserved before resumes the same turn.
 */
final readonly class StartTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  ScriptEditorBindingResolver<Option<ScriptEditorBinding>>  $editorBinding
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('request.sessionId'), Lock]
        private AgentSessionResolver $session,

        #[Optional]
        private ScriptEditorBindingResolver $editorBinding,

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

        $request = $command->request;
        $isNewTurn = $session->turnOf($request->id)->isEmpty();
        $admission = $this->reserveTurn($request, $session);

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
        if ($session->isDeparting() && $this->editorBinding->exists()) {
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
        $turn = $existingTurn->getOrCall(fn () => $this->newTurn($request, $session));

        if ($turn === null) {
            return TurnAdmission::Busy;
        }

        if (! $turn->isReserved()) {
            return TurnAdmission::Closed;
        }

        if ($existingTurn->isDefined()) {
            return TurnAdmission::Admitted;
        }

        foreach ($request->originKeys as $originKey) {
            $turn->createTurnOriginReceipt($originKey);
        }

        $session->startTurn();

        return TurnAdmission::Admitted;
    }

    /**
     * A new turn for the request, once the session's policy is known to be frozen.
     *
     * @throws StartRefused when the session started before its policy was frozen
     */
    private function newTurn(TurnRequest $request, AgentSession $session): SessionTurn|null
    {
        $session->assertPolicyFrozen();

        return SessionTurn::create($request);
    }
}
