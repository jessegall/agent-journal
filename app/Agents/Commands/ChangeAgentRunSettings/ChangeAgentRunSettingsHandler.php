<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentRunSettings;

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

final readonly class ChangeAgentRunSettingsHandler implements CommandHandler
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
     * The session runs at the new settings from its next turn on; a running turn is restarted once to take them.
     *
     * @return Generator<int, RestartAgentCommand>
     *
     * @throws SessionSettingRefused
     * @throws CommandRefusal when the session's driver and settings are chosen in its own terminal
     */
    public function handle(ChangeAgentRunSettingsCommand $command): Generator
    {
        $session = $this->sessionFor($command);

        $this->assertSettingsOffered($session, $command);

        $model = $command->model ?? $session->model;
        $effort = $command->effort ?? $session->effort;
        $changed = $this->changedSettings($session, $model, $effort);

        if ($changed === []) {
            return;
        }

        $session->changeRunSettings($model, $effort);

        yield new RestartAgentCommand($session->agent_id, $changed);
    }

    private function sessionFor(ChangeAgentRunSettingsCommand $command): AgentSession
    {
        $live = $this->session->resolve();

        if ($live->isEmpty()) {
            throw SessionSettingRefused::sessionEnded($command->sessionId);
        }

        return $live->get();
    }

    private function assertSettingsOffered(AgentSession $session, ChangeAgentRunSettingsCommand $command): void
    {
        $driver = $this->drivers->get($session->driver_key);
        $driver->assertChangeableByJournal();

        $model = $command->model;
        $effort = $command->effort;

        if ($model !== null && ! in_array($model, $driver->models(), true)) {
            throw SessionSettingRefused::notOffered('model', $model, $driver->label());
        }

        if ($effort !== null && ! in_array($effort, $driver->efforts(), true)) {
            throw SessionSettingRefused::notOffered('effort', $effort, $driver->label());
        }
    }

    /**
     * The settings the new values change, in the order a restart names them.
     *
     * @return list<RestartSetting>
     */
    private function changedSettings(AgentSession $session, string $model, string $effort): array
    {
        $changed = [];

        if ($model !== $session->model) {
            $changed[] = RestartSetting::Model;
        }

        if ($effort !== $session->effort) {
            $changed[] = RestartSetting::Effort;
        }

        return $changed;
    }
}
