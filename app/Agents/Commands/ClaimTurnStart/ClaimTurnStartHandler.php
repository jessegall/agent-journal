<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnStart;

use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ProfileRevisionRetirementResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use App\Skills\SessionSkillService;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

final readonly class ClaimTurnStartHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

        #[Resolver]
        private ProfileRevisionRetirementResolver $retirement,

        // ----------[ Dependencies ]----------

        private SessionSkillService $skills,
        private SessionDriverLock $locks,
        private DriverService $drivers,

    ) {}

    public function handle(ClaimTurnStartCommand $command): bool
    {
        $this->locks->assertHeld($command->sessionId);
        $session = $this->session->resolve();
        $reserved = $session->turnOf($command->turnId)->filter(static fn (SessionTurn $turn) => $turn->isReserved());

        if ($reserved->isEmpty() || ! $session->isTakingTurns()) {
            return false;
        }

        $this->claim($session, $reserved->get());

        return true;
    }

    private function claim(AgentSession $session, SessionTurn $locked): void
    {
        $this->drivers->get($session->driver_key)->assertStartableByJournal();

        if ($this->retirement->isRetired($session->profile_key, $session->profile_revision)->resolve()) {
            throw ProfileRefused::retiredRevision();
        }

        $this->skills->hand($session);
        $account = AccountResolver::one($session->account_id)->resolve();
        $locked->claimStart($account->login_folder);
    }
}
