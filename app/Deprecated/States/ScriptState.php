<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Contracts\HookInput;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Events\TurnWorkArrived;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\ScriptedMomentRunner;
use App\Deprecated\States\Contracts\ScriptMomentRunner;
use App\Deprecated\States\Contracts\Work\PassiveState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\SessionStart;
use Generator;
use Illuminate\Support\Str;
use App\Deprecated\States\AgentState;

/**
 * @deprecated
 */
#[StateType('core.profiles.script', schemaVersion: 1)]
final class ScriptState extends AgentState implements PassiveState, ScriptedMomentRunner, SubjectState, UniqueState
{
    private readonly StackTarget $target;

    public function __construct(SessionStart $start, private readonly ScriptMomentRunner $execution)
    {
        $this->target = $start->target;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->target->sessionId, 0);
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SessionFact || $event->sessionId === $this->target->sessionId;
    }

    /**
     * @return Generator<int, Command<mixed>|ContextLine>
     */
    public function handleHook(HookInput $input, NativeHookObservation|null $observation = null): Generator
    {
        $guidance = yield from $this->execution->forHook($this->target->sessionId, $input, $observation);

        if ($guidance !== null) {
            yield new ContextLine($guidance);
        }
    }

    /**
     * @return Generator<int, Command<mixed>|Event>
     */
    public function handleFact(Event $event): Generator
    {
        $guidance = yield from $this->execution->forEvent($this->target->sessionId, $event);

        if ($guidance !== null) {
            $notice = 'script:'.Str::ulid();

            yield new TurnWorkArrived(
                $this->target->agentId,
                $this->target->sessionId,
                $notice,
                $guidance,
            );
        }
    }
}
