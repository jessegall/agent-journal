<?php

declare(strict_types=1);

namespace App\Agents\Commands\SwitchAgent;

use App\Agents\AgentStopService;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Exceptions\StartRefused;
use App\Models\Accounts\Account;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Sessions\AgentSessions;

final readonly class SwitchAgentHandler implements CommandHandler
{
    public function __construct(
        private DriverService $drivers,
        private AgentSessions $sessions,
        private AgentStopService $stops,
    ) {}

    /**
     * @throws SessionSettingRefused
     * @throws StartRefused
     */
    public function handle(SwitchAgentCommand $command): void
    {
        $agent = Agent::query()->findOrFail($command->agentId);
        $driver = $this->drivers->get($command->driver);
        $account = Account::query()->findOrFail($command->accountId);

        if ($account->driver !== $driver->key()) {
            throw StartRefused::accountOfOtherDriver($account->label, $driver->label());
        }

        if (! in_array($command->model, $driver->models(), true)) {
            throw SessionSettingRefused::notOffered('model', $command->model, $driver->label());
        }

        $session = AgentSession::findLiveOf($agent->id);

        if ($session !== null && $session->driver_key === $driver->key() && $session->account_id === $account->id) {
            $session->changeRunSettings($command->model, $session->effort);

            return;
        }

        $effort = $session->effort ?? $driver->defaultEffort();

        if ($session !== null) {
            $this->stops->stop($session);
        }

        $this->sessions->start($agent, $driver->key(), $account->id, $command->model, $effort);
    }
}
