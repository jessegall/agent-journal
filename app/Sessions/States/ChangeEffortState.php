<?php

declare(strict_types=1);

namespace App\Sessions\States;

use App\Agents\Commands\RecordAgentEffort\RecordAgentEffortCommand;
use App\Agents\Drivers\Contracts\DriverRequestEvent;
use App\Contracts\Events\Event;
use App\Events\Sessions\DriverRequestApplied;
use App\Events\Sessions\DriverRequestCancelled;
use App\Events\Sessions\DriverRequestRepaired;
use App\Events\Sessions\DriverRequestResolvedAsNotApplied;
use App\Events\Sessions\DriverRequestSuperseded;
use App\Stacks\AgentState;
use App\Stacks\Attributes\StateType;
use App\Stacks\References\SubjectReference;
use App\Stacks\StartPayloads\DriverSettingStart;

/**
 * A session asked to run at another effort: it holds the effort and the driver request that carries it, and once the
 * driver applied the request it records the effort on the session's runtime, so every later start runs at it. A
 * request cancelled, superseded or resolved as not applied ends it with nothing recorded.
 */
#[StateType('core.drivers.change_effort', schemaVersion: 1)]
final class ChangeEffortState extends AgentState
{
    private bool $isSettled = false;

    /**
     * The effort a repair of the request put in place of the one asked, which the driver applies instead.
     */
    private string|null $repairedEffort = null;

    private readonly string $agentId;

    private readonly string $sessionId;

    private readonly string $requestId;

    private readonly string $effort;

    public function __construct(DriverSettingStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
        $this->requestId = $start->request->id;
        $this->effort = (string) $start->request->effort;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->requestId, 0);
    }

    public function isFinished(): bool
    {
        return $this->isSettled;
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    public function listensTo(Event $event): bool
    {
        return $event instanceof DriverRequestEvent && $event->requestId === $this->requestId;
    }

    // ----------[ Events ]----------

    public function onDriverRequestApplied(DriverRequestApplied $event): RecordAgentEffortCommand
    {
        $this->isSettled = true;

        return new RecordAgentEffortCommand($this->agentId, $this->sessionId, $this->repairedEffort ?? $this->effort);
    }

    /**
     * The request was repaired with another effort, which is the one the driver applies now.
     */
    public function onDriverRequestRepaired(DriverRequestRepaired $event): void
    {
        $this->repairedEffort = $event->setting;
    }

    public function onDriverRequestCancelled(DriverRequestCancelled $event): void
    {
        $this->isSettled = true;
    }

    public function onDriverRequestSuperseded(DriverRequestSuperseded $event): void
    {
        $this->isSettled = true;
    }

    public function onDriverRequestResolvedAsNotApplied(DriverRequestResolvedAsNotApplied $event): void
    {
        $this->isSettled = true;
    }
}
