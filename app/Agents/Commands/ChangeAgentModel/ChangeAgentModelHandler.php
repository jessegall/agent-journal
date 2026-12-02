<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentModel;

use App\Agents\Exceptions\SessionSettingRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;

final readonly class ChangeAgentModelHandler implements CommandHandler
{
    public function __construct(private DriverService $drivers) {}

    /**
     * @throws SessionSettingRefused
     */
    public function handle(ChangeAgentModelCommand $command): void
    {
        $session = AgentSession::findLiveOf($command->agentId);

        if ($session === null || $session->id !== $command->sessionId) {
            throw SessionSettingRefused::sessionEnded($command->sessionId);
        }

        $driver = $this->drivers->get($session->driver_key);

        if (! in_array($command->model, $driver->models(), true)) {
            throw SessionSettingRefused::notOffered('model', $command->model, $driver->label());
        }

        $session->changeRunSettings($command->model, $session->effort);
    }
}
