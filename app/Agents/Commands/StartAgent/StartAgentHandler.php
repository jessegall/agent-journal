<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgent;

use App\Actors\Contracts\PersonalInboxProvisioner;
use App\Agents\AgentCreation;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Exceptions\StartRefused;
use App\Models\Accounts\Account;
use App\Profiles\Data\ProfileKey;
use App\Projects\Data\NoProject;
use App\Sessions\AgentSessions;
use App\Sessions\Contracts\ProfileResolver;
use App\Support\ActorReference;

final readonly class StartAgentHandler implements CommandHandler
{
    public function __construct(
        private DriverService $drivers,
        private AgentSessions $sessions,
        private PersonalInboxProvisioner $inboxes,
        private ProfileResolver $profiles,
    ) {}

    /**
     * @throws StartRefused
     */
    public function handle(StartAgentCommand $command): string
    {
        $driver = $this->drivers->get($command->driver);
        $account = Account::query()->findOrFail($command->accountId);

        if ($account->driver !== $driver->key()) {
            throw StartRefused::accountOfOtherDriver($account->label, $driver->label());
        }

        $profile = $this->profiles->snapshotFor(ProfileKey::fromString($command->profileKey));

        if (! $profile->isAttachable()) {
            throw StartRefused::profileOnlyForSubagents($command->profileKey);
        }

        $agent = AgentCreation::create($command->name, $profile->key->key, new NoProject());
        $this->inboxes->provision(ActorReference::of($agent), $agent->name);
        $this->sessions->start($agent, $driver->key(), $account->id, $command->model, $command->effort);

        return $agent->id;
    }
}
