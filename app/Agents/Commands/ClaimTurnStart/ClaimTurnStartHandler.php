<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnStart;

use App\Accounts\Models\Account;
use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Profiles\Models\ProfileRevisionRetirement;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Skills\SessionSkillService;

final readonly class ClaimTurnStartHandler implements CommandHandler
{
    public function __construct(private SessionSkillService $skills, private DriverService $drivers) {}

    public function handle(ClaimTurnStartCommand $command): bool
    {
        $turn = SessionTurnResolver::ofRequest($command->turnId)->optional()->resolve()->getOrElse(null);

        if ($turn === null) {
            return false;
        }

        $session = AgentSessionResolver::forUpdate($turn->session_id)->locked()->one()->resolve();

        $locked = SessionTurnResolver::reservation($turn->id)->locked()->optional()->resolve()->getOrElse(null);

        if ($locked === null || ! $session->isTakingTurns()) {
            return false;
        }

        $this->claim($session, $locked);

        return true;
    }

    private function claim(AgentSession $session, SessionTurn $locked): void
    {
        $this->drivers->get($session->driver_key)->assertStartableByJournal();

        if (ProfileRevisionRetirement::isRetired($session->profile_key, $session->profile_revision)) {
            throw ProfileRefused::retiredRevision();
        }

        $this->skills->hand($session);
        $account = Account::query()->findOrFail($session->account_id);
        $locked->claimStart($account->login_folder);
    }
}
