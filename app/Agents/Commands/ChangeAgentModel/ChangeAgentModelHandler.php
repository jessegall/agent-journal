<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentModel;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\CommandRefusal;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('The new model and the restart that takes it commit together.')]
final readonly class ChangeAgentModelHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * The session runs at the new model from its next turn on; a running turn is restarted to take it.
     *
     * @return Generator<int, RestartAgentCommand>
     *
     * @throws SessionSettingRefused
     * @throws CommandRefusal when the session's driver and settings are chosen in its own terminal
     */
    public function handle(ChangeAgentModelCommand $command): Generator
    {
        $session = $this->session->liveForAgentWithId($command->agentId, $command->sessionId)->resolve();

        if ($session === null) {
            throw SessionSettingRefused::sessionEnded($command->sessionId);
        }

        $driver = $this->drivers->get($session->driver_key);
        $driver->assertChangeableByJournal();

        if (! in_array($command->model, $driver->models(), true)) {
            throw SessionSettingRefused::notOffered('model', $command->model, $driver->label());
        }

        if ($session->model === $command->model) {
            return;
        }

        $session->changeRunSettings($command->model, $session->effort);

        yield new RestartAgentCommand($session->agent_id, [RestartSetting::Model]);
    }
}
