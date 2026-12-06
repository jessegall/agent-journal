<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentEffort;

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

#[AtomicChildren('The new effort and the restart that takes it commit together.')]
final readonly class ChangeAgentEffortHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * The session runs at the new effort from its next turn on; a running turn is restarted to take it.
     *
     * @return Generator<int, RestartAgentCommand>
     *
     * @throws SessionSettingRefused
     * @throws CommandRefusal when the session's driver and settings are chosen in its own terminal
     */
    public function handle(ChangeAgentEffortCommand $command): Generator
    {
        $session = $this->session->liveForAgentWithId($command->agentId, $command->sessionId)->resolve();

        if ($session === null) {
            throw SessionSettingRefused::sessionEnded($command->sessionId);
        }

        $driver = $this->drivers->get($session->driver_key);
        $driver->assertChangeableByJournal();

        if (! in_array($command->effort, $driver->efforts(), true)) {
            throw SessionSettingRefused::notOffered('effort', $command->effort, $driver->label());
        }

        if ($session->effort === $command->effort) {
            return;
        }

        $session->changeRunSettings($session->model, $command->effort);

        yield new RestartAgentCommand($session->agent_id, [RestartSetting::Effort]);
    }
}
