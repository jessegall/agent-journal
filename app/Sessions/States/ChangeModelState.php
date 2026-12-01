<?php

declare(strict_types=1);

namespace App\Sessions\States;

use App\Agents\Commands\RecordAgentModel\RecordAgentModelCommand;
use App\Agents\Drivers\Contracts\DriverRequestEvent;
use App\Contracts\Events\Event;
use App\Events\Sessions\DriverRequestApplied;
use App\Events\Sessions\DriverRequestCancelled;
use App\Events\Sessions\DriverRequestRepaired;
use App\Events\Sessions\DriverRequestResolvedAsNotApplied;
use App\Events\Sessions\DriverRequestSuperseded;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\References\SubjectReference;
use App\States\StartPayloads\DriverSettingStart;

/**
 * A session asked to run at another model: it holds the model and the driver request that carries it, and once the
 * driver applied the request it records the model on the session's runtime, so every later start runs at it. A
 * request cancelled, superseded or resolved as not applied ends it with nothing recorded.
 */
#[StateType('core.drivers.change_model', schemaVersion: 1)]
final class ChangeModelState extends AgentState
{
    private bool $isSettled = false;

    /**
     * The model a repair of the request put in place of the one asked, which the driver applies instead.
     */
    private string|null $repairedModel = null;

    private readonly string $agentId;

    private readonly string $sessionId;

    private readonly string $requestId;

    private readonly string $model;

    public function __construct(DriverSettingStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
        $this->requestId = $start->request->id;
        $this->model = (string) $start->request->model;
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

    public function onDriverRequestApplied(DriverRequestApplied $event): RecordAgentModelCommand
    {
        $this->isSettled = true;

        return new RecordAgentModelCommand($this->agentId, $this->sessionId, $this->repairedModel ?? $this->model);
    }

    /**
     * The request was repaired with another model, which is the one the driver applies now.
     */
    public function onDriverRequestRepaired(DriverRequestRepaired $event): void
    {
        $this->repairedModel = $event->setting;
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
