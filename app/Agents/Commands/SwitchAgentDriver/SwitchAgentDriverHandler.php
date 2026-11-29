<?php

declare(strict_types=1);

namespace App\Agents\Commands\SwitchAgentDriver;

use App\Agents\Commands\InterruptAgent\InterruptAgentCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Exceptions\DriverSwitchStale;
use App\Agents\Values\DriverSwitchReceipt;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\DriverSwitch;
use App\Sessions\AgentSessions;
use App\Sessions\Contracts\ProfileSelections;
use App\Sessions\Contracts\StartPreflight;
use Generator;

#[AtomicChildren('The turn and the session stop in the transaction that records the switch.')]
final readonly class SwitchAgentDriverHandler implements CommandHandler
{
    public function __construct(
        private ProfileSelections $profiles,
        private StartPreflight $preflight,
        private DriverCatalogue $drivers,
        private AgentSessions $sessions,
    ) {}

    /**
     * @throws DriverSwitchStale
     */
    /**
     * @return Generator<int, StopAgentCommand|InterruptAgentCommand, mixed, DriverSwitchReceipt>
     */
    public function handle(SwitchAgentDriverCommand $command): Generator
    {
        $this->sessions->holdChangeLock($command->agentId);
        $existing = DriverSwitch::findForRequest($command->requestId);

        if ($existing !== null) {
            return DriverSwitchReceipt::of($existing);
        }

        $agent = Agent::query()->findOrFail($command->agentId);
        $this->assertCurrent($agent, $command);
        $session = AgentSession::query()->findOrFail($command->expectedSessionId);
        // A target its driver cannot run, such as the Codex terminal, is refused with its reason before a switch exists.
        $pin = $this->drivers->pinned($command->target->driver, $command->target->driverType);

        $switch = DriverSwitch::create(
            $command->requestId,
            $session,
            $command->expectedGeneration,
            $command->target,
            $pin,
            $command->dispatchedBy()->id,
        );

        $target = $command->target;
        $selection = $this->profiles->select($command->profile, $command->requested, $target->driver, null);
        $refusals = $this->preflight->refusals($selection->proposal($target->driverType, $command->requested->model));

        if ($refusals === []) {
            $switch->markPreflighted();
            $switch->beginStopping(AgentRuntime::findForSession($session->id));

            yield from $this->stopTurn($command);

            yield new StopAgentCommand($agent->id, $session->id, $command->requestId);
        } else {
            $switch->refuse($refusals[0]->value);
        }

        return DriverSwitchReceipt::of($switch);
    }

    /**
     * Ends the current turn first when the owner chose not to wait for it, so the switch starts at once.
     */
    /**
     * @return Generator<int, InterruptAgentCommand, mixed, void>
     */
    private function stopTurn(SwitchAgentDriverCommand $command): Generator
    {
        if ($command->stopsTurn) {
            $turn = "{$command->requestId}-turn";

            yield new InterruptAgentCommand($command->agentId, $command->expectedSessionId, $turn);
        }
    }

    /**
     * @throws DriverSwitchStale
     */
    private function assertCurrent(Agent $agent, SwitchAgentDriverCommand $command): void
    {
        if (AgentProjectChange::findOpenOf($agent->id) !== null) {
            throw AgentProjectChangeRefused::pending($agent->id);
        }

        $runtime = AgentRuntime::findForSession($command->expectedSessionId);
        $generation = $runtime === null ? 0 : $runtime->process_generation;

        $isCurrent = $agent->current_session_id === $command->expectedSessionId
            && $generation === $command->expectedGeneration;

        if (! $isCurrent) {
            throw DriverSwitchStale::forAgent($agent->id, $agent->current_session_id);
        }
    }
}
