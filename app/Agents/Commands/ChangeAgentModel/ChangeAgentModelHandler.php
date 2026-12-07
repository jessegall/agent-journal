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
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, new PredicateScope('liveForAgent', new Bind('agentId')))]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class ChangeAgentModelHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind]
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
        $session = $this->sessionFor($command);

        $model = $command->model;

        $this->assertModelOffered($session, $model);

        if ($session->model === $model) {
            return;
        }

        $session->changeRunSettings($model, $session->effort);

        yield new RestartAgentCommand($session->agent_id, [RestartSetting::Model]);
    }

    private function sessionFor(ChangeAgentModelCommand $command): AgentSession
    {
        $live = $this->session->resolve();

        if ($live->isEmpty()) {
            throw SessionSettingRefused::sessionEnded($command->sessionId);
        }

        return $live->get();
    }

    private function assertModelOffered(AgentSession $session, string $model): void
    {
        $driver = $this->drivers->get($session->driver_key);
        $driver->assertChangeableByJournal();

        $offered = $driver->models();

        if (! in_array($model, $offered, true)) {
            throw SessionSettingRefused::notOffered('model', $model, $driver->label());
        }
    }
}
