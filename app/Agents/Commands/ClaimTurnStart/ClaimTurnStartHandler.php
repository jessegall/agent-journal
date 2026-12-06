<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnStart;

use App\Accounts\Models\Account;
use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ProfileRevisionRetirementResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use App\Skills\SessionSkillService;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;

final readonly class ClaimTurnStartHandler implements CommandHandler
{
    /**
     * @param  SessionTurnResolver<Option<SessionTurn>>  $found
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     * @param  AccountResolver<Account>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Bind('turnId')]
        private SessionTurnResolver $found,

        #[ResolvesAs(ModelResolver::ONE), Bind('found.session_id'), Locked]
        private AgentSessionResolver $session,

        #[ResolvesAs(ModelResolver::OPTION), Bind('turnId'), Locked]
        private SessionTurnResolver $turn,

        #[Resolver]
        private ProfileRevisionRetirementResolver $retirement,

        #[ResolvesAs(ModelResolver::ONE), Bind('session.account_id')]
        private AccountResolver $account,

        // ----------[ Dependencies ]----------

        private SessionSkillService $skills,
        private SessionDriverLock $locks,
        private DriverService $drivers,

    ) {}

    public function handle(ClaimTurnStartCommand $command): bool
    {
        return $this->found->resolve()->map($this->isClaimedFor(...))->getOrElse(false);
    }

    /**
     * Claims the turn's start while its reservation stands and its session takes turns; the session is locked first.
     */
    private function isClaimedFor(SessionTurn $turn): bool
    {
        $this->locks->assertHeld($turn->session_id);
        $session = $this->session->resolve();
        $locked = $this->turn->reserved()->resolve();

        if ($locked->isEmpty() || ! $session->isTakingTurns()) {
            return false;
        }

        $this->claim($session, $locked->get());

        return true;
    }

    private function claim(AgentSession $session, SessionTurn $locked): void
    {
        $this->drivers->get($session->driver_key)->assertStartableByJournal();

        if ($this->retirement->isRetired($session->profile_key, $session->profile_revision)->resolve()) {
            throw ProfileRefused::retiredRevision();
        }

        $this->skills->hand($session);
        $account = $this->account->resolve();
        $locked->claimStart($account->login_folder);
    }
}
