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
use App\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;

/**
 * @deprecated
 */
#[Atomic]

final readonly class ChangeAgentRunSettingsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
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
        $sessionId = $command->sessionId;

        $running = $this->session->byId($sessionId)->running()->resolve();

        if ($running->isEmpty()) {
            throw SessionSettingRefused::sessionEnded($sessionId);
        }

        $session = $running->get();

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
        $model = $command->model;
        $effort = $command->effort;

        $driver = $this->drivers->get($session->driver_key);
        $driver->assertChangeableByJournal();

        if ($model !== null) {
            $driver->assertOffersModel($model);
        }

        if ($effort !== null) {
            $driver->assertOffersEffort($effort);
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
        return $changed !== [];
    }

    private function hasDifferentModel(string $model, AgentSession $session): bool
    {
        return $model !== $session->model;
    }

    private function hasDifferentEffort(string $effort, AgentSession $session): bool
    {
        return $effort !== $session->effort;
    }
}
