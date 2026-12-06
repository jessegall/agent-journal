<?php

declare(strict_types=1);

namespace App\Scripts\States;

use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\AgentText;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\NativeHookObservation;
use App\Scripts\Contracts\ScriptedMomentRunner;
use App\Scripts\ScriptMomentExecution;
use App\Sessions\Contracts\SessionFact;
use App\Sessions\Events\TurnWorkArrived;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\PassiveState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Data\StackTarget;
use App\States\Decisions\ContextLine;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use Generator;
use Illuminate\Support\Str;

#[StateType('core.profiles.script', schemaVersion: 1)]
final class ProfileScriptState extends AgentState implements PassiveState, ScriptedMomentRunner, SubjectState, UniqueState
{
    private readonly StackTarget $target;

    public function __construct(SessionStart $start, private readonly ScriptMomentExecution $execution)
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
            yield new ContextLine(AgentText::of('core.scripts.guidance', ['text' => $guidance]));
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
