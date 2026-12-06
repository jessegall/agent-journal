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
use App\Skills\SessionSkillService;
use App\Support\Resolver\Attributes\Resolver;

final readonly class ClaimTurnStartHandler implements CommandHandler
{
    public function __construct(
        private SessionSkillService $skills,
        private DriverService $drivers,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Resolver(lock: true)]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private ProfileRevisionRetirementResolver $profileRevisionRetirementResolver,
        #[Resolver]
        private AccountResolver $accountResolver,
    ) {}

    public function handle(ClaimTurnStartCommand $command): bool
    {
        $found = $this->sessionTurnResolver->ofRequest($command->turnId)->optional()->resolve();

        if ($found->isEmpty()) {
            return false;
        }

        $turn = $found->get();

        $session = $this->agentSessionResolver->forUpdate($turn->session_id)->one()->resolve();

        $foundLocked = $this->sessionTurnResolver->reservation($turn->id)->locked()->optional()->resolve();

        if ($foundLocked->isEmpty()) {
            return false;
        }

        $locked = $foundLocked->get();

        if (! $session->isTakingTurns()) {
            return false;
        }

        $this->claim($session, $locked);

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
