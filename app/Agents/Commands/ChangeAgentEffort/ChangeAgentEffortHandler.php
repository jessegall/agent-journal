<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentEffort;

use App\Agents\Exceptions\SessionSettingRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;

final readonly class ChangeAgentEffortHandler implements CommandHandler
{
    public function __construct(private DriverService $drivers) {}

    /**
     * @throws SessionSettingRefused
     */
    public function handle(ChangeAgentEffortCommand $command): void
    {
        $session = AgentSession::findLiveOf($command->agentId);

        if ($session === null || $session->id !== $command->sessionId) {
            throw SessionSettingRefused::sessionEnded($command->sessionId);
        }

        $driver = $this->drivers->get($session->driver_key);

        if (! in_array($command->effort, $driver->efforts(), true)) {
            throw SessionSettingRefused::notOffered('effort', $command->effort, $driver->label());
        }

        $session->changeRunSettings($session->model, $command->effort);
    }
}
