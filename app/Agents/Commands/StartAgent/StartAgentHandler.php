<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgent;

use App\Actors\Contracts\PersonalInboxProvisioner;
use App\Agents\AgentCreation;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Exceptions\StartRefused;
use App\Models\Accounts\Account;
use App\Projects\Values\NoProject;
use App\Sessions\AgentSessions;
use App\Support\ActorReference;
use App\Values\ProfileBase;

final readonly class StartAgentHandler implements CommandHandler
{
    public function __construct(
        private DriverService $drivers,
        private AgentSessions $sessions,
        private PersonalInboxProvisioner $inboxes,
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

        $agent = AgentCreation::create($command->name, ProfileBase::agent()->key, new NoProject());
        $this->inboxes->provision(ActorReference::of($agent), $agent->name);
        $this->sessions->start($agent, $driver->key(), $account->id, $command->model, $command->effort);

        return $agent->id;
    }
}
