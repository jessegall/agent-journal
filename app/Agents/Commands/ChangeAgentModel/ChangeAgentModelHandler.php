<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentModel;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\CommandRefusal;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\Scopes\LiveAgentSessionScope;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, LiveAgentSessionScope::class)]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class ChangeAgentModelHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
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
        $session = $this->session->resolve();

        $model = $command->model;

        $driver = $this->drivers->get($session->driver_key);

        $driver->assertChangeableByJournal();
        $driver->assertOffersModel($model);

        if ($session->model === $model) {
            return;
        }

        $session->changeRunSettings($model, $session->effort);

        yield new RestartAgentCommand($session->agent_id, [RestartSetting::Model]);
    }
}
