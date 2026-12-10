<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnStart;

use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Models\SessionTurn;
use App\Skills\Commands\HandSessionSkills\HandSessionSkillsCommand;
use App\Skills\SessionSkillService;
use App\Support\Resolver\Attributes\Lock;
use Generator;
use PhpOption\Option;

/**
 * @deprecated
 */
#[Atomic]
final readonly class ClaimTurnStartHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private SessionSkillService $skills,
        private DriverService $drivers,
        private AgentProfileReader $profiles,

    ) {}

    /**
     * @return Generator<int, HandSessionSkillsCommand, mixed, bool>
     */
    public function handle(ClaimTurnStartCommand $command): Generator
    {
        $session = $this->session->byId($command->sessionId)->resolve();

        $reserved = $session->turnOf($command->turnId)->filter(static fn (SessionTurn $turn) => $turn->isReserved());

        if ($this->hasNoClaimableTurn($reserved, $session)) {
            return false;
        }

        $this->assertStartable($session);

        yield new HandSessionSkillsCommand($session->id);

        $this->claim($session, $reserved->get());

        return true;
    }

    /**
     * @throws ProfileRefused
     */
    private function assertStartable(AgentSession $session): void
    {
        $this->drivers->get($session->driver_key)->assertStartableByJournal();

        if ($this->hasRetiredProfile($session)) {
            throw ProfileRefused::retiredRevision();
        }
    }

    /**
     * Whether the session was started on a profile revision that is retired since; a session without a profile has
     * none.
     */
    private function hasRetiredProfile(AgentSession $session): bool
    {
        if ($session->profile_key === null || $session->profile_revision === null) {
            return false;
        }

        return $this->profiles->isRevisionRetired($session->profile_key, $session->profile_revision);
    }

    /**
     * Writes the skills the session was just handed into its folder, then claims the turn's start.
     */
    private function claim(AgentSession $session, SessionTurn $locked): void
    {
        $session->refresh();
        $resource = $session->load('skillGeneration')->asResource();
        $this->skills->writeFolder($resource);
        $account = AccountResolver::one($session->account_id)->resolve();
        $locked->claimStart($account->login_folder);
    }

    /** @param  \PhpOption\Option<*>  $reserved */
    private function hasNoClaimableTurn(Option $reserved, AgentSession $session): bool
    {
        return $reserved->isEmpty() || ! $session->isTakingTurns();
    }
}
