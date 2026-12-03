<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgent;

use App\Accounts\Models\Account;
use App\Actors\ActorReference;
use App\Actors\Contracts\PersonalInboxProvisioner;
use App\Agents\AgentCreation;
use App\Agents\Dtos\NoProject;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\DriverService;
use App\Profiles\Data\ProfileKey;
use App\Sessions\AgentSessions;
use App\Sessions\Contracts\ProfileRepository;

final readonly class StartAgentHandler implements CommandHandler
{
    public function __construct(
        private DriverService $drivers,
        private AgentSessions $sessions,
        private PersonalInboxProvisioner $inboxes,
        private ProfileRepository $profiles,
    ) {}

    /**
     * @throws StartRefused
     */
    public function handle(StartAgentCommand $command): string
    {
        $start = $command->start;
        $driver = $this->drivers->get($start->driver);
        $starter = $command->dispatchedBy();
        $this->assertAccountFits($starter, $start->accountId, $driver);

        $profile = $this->profiles->snapshotFor(ProfileKey::fromString($start->profileKey));

        // The owner starts only a profile meant to be talked to; an agent may start any profile as its child.
        if (! $starter->isAgent() && ! $profile->isAttachable()) {
            throw StartRefused::profileOnlyForSubagents($start->profileKey);
        }

        $agent = $this->agentStartedBy($starter, $start->name, $profile->key->key);
        $this->inboxes->provision(ActorReference::of($agent), $agent->name);
        $this->sessions->start($agent, $driver->key(), $start->accountId, $start->model, $start->effort);

        return $agent->id;
    }

    /**
     * The account runs on the driver chosen. The owner names any of the owner's accounts; an agent, which never reads accounts,
     * starts its child on the account its own session runs on.
     *
     * @throws StartRefused
     */
    private function assertAccountFits(ActorReference $starter, string $accountId, AgentDriver $driver): void
    {
        if ($starter->isAgent()) {
            $session = AgentSession::findLiveOf($starter->id) ?? throw StartRefused::notRunning($starter->id);

            if ($session->account_id !== $accountId || $session->driver_key !== $driver->key()) {
                throw StartRefused::accountNotOwn($accountId);
            }

            return;
        }

        $account = Account::query()->findOrFail($accountId);

        if ($account->driver !== $driver->key()) {
            throw StartRefused::accountOfOtherDriver($account->label, $driver->label());
        }
    }

    /**
     * The new agent: a child of the agent that starts it, or a root agent of its own when the owner does.
     */
    private function agentStartedBy(ActorReference $starter, string $name, string $profileKey): Agent
    {
        if ($starter->isAgent()) {
            $parent = Agent::query()->findOrFail($starter->id);

            return Agent::createForParent($parent, $name, $profileKey);
        }

        return AgentCreation::create($name, $profileKey, new NoProject());
    }
}
