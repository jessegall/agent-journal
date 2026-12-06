<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgent;

use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Actors\Contracts\CurrentActor;
use App\Agents\AgentProjectAssignment;
use App\Agents\Dtos\AgentStart;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Support\AgentProfileProvider;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\CommandRefusal;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\DriverService;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\ProfileKey;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Contracts\ProfileRepository;
use App\Support\Resolver\Attributes\Resolver;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[AtomicChildren('A started agent has its default inbox.')]
final readonly class StartAgentHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        #[Resolver]
        private AgentResolver $agent,

        #[Resolver]
        private AccountResolver $account,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private ProfileRepository $profiles,
        private AgentProfileProvider $agentProfiles,
        private AgentProjectAssignment $projects,
        private CurrentActor $actors,

    ) {}

    /**
     * @return Generator<int, ProvisionActorInboxCommand|OpenSessionCommand, mixed, string>
     *
     * @throws StartRefused
     * @throws CommandRefusal when the driver's agents start only in their own terminal
     */
    public function handle(StartAgentCommand $command): Generator
    {
        $start = $command->start;
        $driver = $this->startableDriver($start);
        $parent = $this->parentFor($start, $driver);
        $profile = $this->startableProfile($start, $parent);

        $agent = $this->startInProjects($start, $parent, $profile);

        yield new ProvisionActorInboxCommand(ActorReference::of($agent), $agent->name);

        yield new OpenSessionCommand(
            $agent->id,
            $driver->key(),
            $start->accountId,
            $start->model,
            $start->effort,
        );

        return $agent->id;
    }

    /** @return Option<Agent> */
    private function parentFor(AgentStart $start, AgentDriver $driver): Option
    {
        if (! $this->actors->startProfileAuthority()->isDefined()) {
            $this->assertOwnerAccountFits($start->accountId, $driver);

            return None::create();
        }

        $starter = $this->actors->actor();
        $session = $this->session->liveFor($starter->id)->resolveOrThrow(StartRefused::notRunning($starter->id));

        if ($session->account_id !== $start->accountId || ! $session->driver_key->equals($driver->key())) {
            throw StartRefused::accountOfAnotherOwner($start->accountId);
        }

        $parent = $this->agent->one($starter->id)->resolve();
        $authorization = $this->agentProfiles->profileAuthorizationOf($parent);

        if ($parent->isDispatchSetOff($authorization)) {
            throw StartRefused::dispatchSetOff($parent->name);
        }

        return new Some($parent);
    }

    private function assertOwnerAccountFits(string $accountId, AgentDriver $driver): void
    {
        $account = $this->account->one($accountId)->resolve();

        if (! $account->driver->equals($driver->key())) {
            throw StartRefused::accountOfOtherDriver($account->label, $driver->label());
        }
    }

    /**
     * @param  Option<Agent>  $parent
     */
    private function agentStartedBy(Option $parent, string $name, ProfileKey $profileKey): Agent
    {
        if ($parent->isDefined()) {
            return Agent::createForParent($parent->get(), $name, $profileKey);
        }

        return Agent::create($name, $profileKey);
    }

    private function startableDriver(AgentStart $start): AgentDriver
    {
        $driver = $this->drivers->get($start->driver);
        $driver->assertStartableByJournal();

        return $driver;
    }

    /** @param Option<Agent> $parent */
    private function startableProfile(AgentStart $start, Option $parent): ProfileSnapshot
    {
        $key = $start->profileKey;
        $profile = $this->profiles->snapshotFor($key);

        if ($parent->isEmpty() && ! $profile->isAttachable()) {
            throw StartRefused::profileOnlyForSubagents($start->profileKey);
        }

        return $profile;
    }

    /** @param Option<Agent> $parent */
    private function startInProjects(AgentStart $start, Option $parent, ProfileSnapshot $profile): Agent
    {
        $projects = $start->projectSet();
        $agent = $this->agentStartedBy($parent, $start->name, $profile->key);

        if ($projects->projects !== []) {
            $this->projects->change($agent, $projects);
        }

        return $agent;
    }
}
