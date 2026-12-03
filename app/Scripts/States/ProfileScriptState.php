<?php

declare(strict_types=1);

namespace App\Scripts\States;

use App\Agents\Contracts\HookInput;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\Dtos\NativeHookObservation;
use App\Scripts\Contracts\ScriptedMoments;
use App\Scripts\ScriptMomentExecution;
use App\Sessions\Contracts\SessionFact;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\PassiveState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use Generator;

#[StateType('core.profiles.script', schemaVersion: 1)]
final class ProfileScriptState extends AgentState implements PassiveState, ScriptedMoments, SubjectState, UniqueState
{
    private readonly string $sessionId;

    public function __construct(SessionStart $start, private readonly ScriptMomentExecution $execution)
    {
        $this->sessionId = $start->target->sessionId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SessionFact || $event->sessionId === $this->sessionId;
    }

    /** @return Generator<int, Command<mixed>> */
    public function handleHook(HookInput $input, NativeHookObservation|null $observation = null): Generator
    {
        yield from $this->execution->forHook($this->sessionId, $input, $observation);
    }

    /** @return Generator<int, Command<mixed>> */
    public function handleFact(Event $event): Generator
    {
        yield from $this->execution->forEvent($this->sessionId, $event);
    }
}
