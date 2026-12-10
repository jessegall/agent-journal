<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgent;

use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Commands\SetAgentProjects\SetAgentProjectsCommand;
use App\Agents\Dtos\AgentStart;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Support\AgentProfileProvider;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\CommandRefusal;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Support\StartProfileKey;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Atomic]
final readonly class StartAgentHandler implements CommandHandler
{
    public function __construct(

        private DriverService $drivers,
        private AgentProfileReader $profiles,
        private AgentProfileProvider $agentProfiles,
        private CurrentActor $actors,

    ) {}

    /**
     * @return Generator<int, SetAgentProjectsCommand|ProvisionActorInboxCommand|OpenSessionCommand, mixed, Agent>
     *
     * @throws StartRefused
     * @throws CommandRefusal when the driver's agents start only in their own terminal
     */
    public function handle(StartAgentCommand $command): Generator
    {
        $start = $command->start;

        $driver = $this->startableDriver($start);
        $parent = $this->parentFor($start, $driver, $command->actor());
        $agent = $this->agentStartedBy($parent, $start);

        yield new SetAgentProjectsCommand($agent->id, $start->projectSet());
        yield new ProvisionActorInboxCommand(ActorReference::of($agent), $agent->name);
        yield new OpenSessionCommand($agent->id, $start->sessionOptions());

        return $agent;
    }

    /** @return Option<Agent> */
    private function parentFor(AgentStart $start, AgentDriver $driver, ActorReference $starter): Option
    {
        if (! $this->actors->startProfileAuthority()->isDefined()) {
            $this->assertOwnerAccountFits($start->accountId, $driver);

            return None::create();
        }

        $parent = AgentResolver::one($starter->id)->resolve();
        $refusal = StartRefused::notRunning($starter->id);
        $session = Option::fromValue($parent->liveSession)->getOrThrow($refusal);

        if ($this->hasDifferentAccountOrDriver($session, $start, $driver)) {
            throw StartRefused::accountOfAnotherOwner($start->accountId);
        }

        $parentResource = $parent->loadMissing('liveSession')->asResource();
        $authorization = $this->agentProfiles->profileAuthorizationOf($parentResource);

        if ($parent->isDispatchSetOff($authorization)) {
            throw StartRefused::dispatchSetOff($parent->name);
        }

        return new Some($parent);
    }

    private function assertOwnerAccountFits(string $accountId, AgentDriver $driver): void
    {
        $account = AccountResolver::one($accountId)->resolve();

        if (! $account->driver->equals($driver->key())) {
            throw StartRefused::accountOfOtherDriver($account->label, $driver->label());
        }
    }

    /**
     * @param  Option<Agent>  $parent
     */
    private function agentStartedBy(Option $parent, AgentStart $start): Agent
    {
        $profileKey = $this->startableProfileKey($start);

        if ($parent->isDefined()) {
            return Agent::createForParent($parent->get(), $start->name, $start->number, $profileKey);
        }

        return Agent::create($start->name, number: $start->number, profileKey: $profileKey);
    }

    /**
     * The key of the profile the start names, once the profile is found; none when it names none.
     */
    private function startableProfileKey(AgentStart $start): StartProfileKey|null
    {
        if ($start->profileKey === null) {
            return null;
        }

        return $this->profiles->snapshotFor($start->profileKey)->key;
    }

    private function startableDriver(AgentStart $start): AgentDriver
    {
        $driver = $this->drivers->get($start->driver);
        $driver->assertStartableByJournal();

        return $driver;
    }

    private function hasDifferentAccountOrDriver(
        AgentSession $session,
        AgentStart $start,
        AgentDriver $driver,
    ): bool {
        return $session->account_id !== $start->accountId || ! $session->driver_key->equals($driver->key());
    }
}
