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
use App\Resolvers\Agents\Scopes\LiveAgentSessionScope;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, LiveAgentSessionScope::class)]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class ChangeAgentRunSettingsHandler implements CommandHandler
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
     * The session runs at the new settings from its next turn on; a running turn is restarted once to take them.
     *
     * @return Generator<int, RestartAgentCommand>
     *
     * @throws SessionSettingRefused
     * @throws CommandRefusal when the session's driver and settings are chosen in its own terminal
     */
    public function handle(ChangeAgentRunSettingsCommand $command): Generator
    {
        $session = $this->session->resolve();

        $this->assertSettingsOffered($session, $command);

        $model = $command->model ?? $session->model;
        $effort = $command->effort ?? $session->effort;
        $changed = $this->changedSettings($session, $model, $effort);

        if (! $this->hasChangedSettings($changed)) {
            return;
        }

        $session->changeRunSettings($model, $effort);

        yield new RestartAgentCommand($session->agent_id, $changed);
    }

    private function assertSettingsOffered(AgentSession $session, ChangeAgentRunSettingsCommand $command): void
    {
        $driver = $this->drivers->get($session->driver_key);
        $driver->assertChangeableByJournal();

        if ($command->model !== null) {
            $driver->assertOffersModel($command->model);
        }

        if ($command->effort !== null) {
            $driver->assertOffersEffort($command->effort);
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

        if ($this->hasDifferentModel($model, $session)) {
            $changed[] = RestartSetting::Model;
        }

        if ($this->hasDifferentEffort($effort, $session)) {
            $changed[] = RestartSetting::Effort;
        }

        return $changed;
    }

    /**
     * @param  array<array-key, mixed>  $changed
     *
     * @phpstan-assert-if-true !array{} $changed
     */
    private function hasChangedSettings(array $changed): bool
    {
        return ! ($changed === []);
    }

    private function hasDifferentModel(string $model, \App\Agents\Models\AgentSession $session): bool
    {
        return $model !== $session->model;
    }

    private function hasDifferentEffort(string $effort, \App\Agents\Models\AgentSession $session): bool
    {
        return $effort !== $session->effort;
    }
}
