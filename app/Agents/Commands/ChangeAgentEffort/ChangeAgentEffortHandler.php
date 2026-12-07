<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentEffort;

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

final readonly class ChangeAgentEffortHandler implements CommandHandler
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
     * The session runs at the new effort from its next turn on; a running turn is restarted to take it.
     *
     * @return Generator<int, RestartAgentCommand>
     *
     * @throws SessionSettingRefused
     * @throws CommandRefusal when the session's driver and settings are chosen in its own terminal
     */
    public function handle(ChangeAgentEffortCommand $command): Generator
    {
        $session = $this->sessionFor($command);

        $effort = $command->effort;

        $this->assertEffortOffered($session, $effort);

        if ($session->effort === $effort) {
            return;
        }

        $session->changeRunSettings($session->model, $effort);

        yield new RestartAgentCommand($session->agent_id, [RestartSetting::Effort]);
    }

    private function sessionFor(ChangeAgentEffortCommand $command): AgentSession
    {
        $live = $this->session->resolve();

        if ($live->isEmpty()) {
            throw SessionSettingRefused::sessionEnded($command->sessionId);
        }

        return $live->get();
    }

    private function assertEffortOffered(AgentSession $session, string $effort): void
    {
        $driver = $this->drivers->get($session->driver_key);
        $driver->assertChangeableByJournal();

        $offered = $driver->efforts();

        if (! in_array($effort, $offered, true)) {
            throw SessionSettingRefused::notOffered('effort', $effort, $driver->label());
        }
    }
}
