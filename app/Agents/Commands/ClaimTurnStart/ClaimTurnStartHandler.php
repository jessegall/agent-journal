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
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use App\Skills\SessionSkillService;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

final readonly class ClaimTurnStartHandler implements CommandHandler
{
    public function __construct(
        private SessionSkillService $skills,
        private SessionDriverLock $locks,
        private DriverService $drivers,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Locked]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private ProfileRevisionRetirementResolver $profileRevisionRetirementResolver,
        #[Resolver]
        private AccountResolver $accountResolver,
    ) {}

    public function handle(ClaimTurnStartCommand $command): bool
    {
        $turn = $this->sessionTurnResolver->optionalById($command->turnId)->resolve();

        return $turn->map($this->isClaimedFor(...))->getOrElse(false);
    }

    /**
     * Claims the turn's start while its reservation stands and its session takes turns; the session is locked first.
     */
    private function isClaimedFor(SessionTurn $turn): bool
    {
        $this->locks->assertHeld($turn->session_id);
        $session = $this->agentSessionResolver->oneById($turn->session_id)->resolve();
        $locked = $this->sessionTurnResolver->reservedWithId($turn->id)->locked()->optional()->resolve();

        if ($locked->isEmpty() || ! $session->isTakingTurns()) {
            return false;
        }

        $this->claim($session, $locked->get());

        return true;
    }

    private function claim(AgentSession $session, SessionTurn $locked): void
    {
        $this->drivers->get($session->driver_key)->assertStartableByJournal();

        if ($this->profileRevisionRetirementResolver->isRetired($session->profile_key, $session->profile_revision)->resolve()) {
            throw ProfileRefused::retiredRevision();
        }

        $this->skills->hand($session);
        $account = $this->accountResolver->oneById($session->account_id)->resolve();
        $locked->claimStart($account->login_folder);
    }
}
