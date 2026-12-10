<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\ResultOrigin;
use App\Deprecated\Bus\Exceptions\HandlerResultRefused;
use App\Deprecated\Bus\Results\ChildCommandDeclaration;
use App\Deprecated\States\Behaviors\Behaviour;
use App\Deprecated\States\Concerns\NamesReplyMethod;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\MessageLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use Closure;
use App\Deprecated\States\StateParticipant;
use App\Deprecated\States\AgentState;

/**
 * A state's lifecycle method, onEnter, onResume or onExit, as an answer origin: its commands run now in the same unit,
 * its facts take their place in the stream, a state it pushes goes onto its own stack; a hook control or a value is
 * refused, naming the method.
 *
 * @deprecated
 */
final readonly class MomentReplyOrigin implements ResultOrigin
{
    use NamesReplyMethod;

    public function __construct(
        private StateParticipant $receiver,
        private string $method,
        private StackTarget $target,
        private ChildCommandDeclaration $children,
    ) {}

    public function isCommand(): bool
    {
        return false;
    }

    public function child(Command $command): ChildOperation
    {
        return $this->children->declare($command);
    }

    public function assertEffectAllowed(Event|AgentState $effect): void
    {
        Behaviour::assertEffectAllowed($this->receiver, $effect, $this->method());
    }

    public function pushTarget(): StackTarget
    {
        return $this->target;
    }

    public function recordControl(StateReplyDecision|ContextLine|MessageLine $control): void
    {
        throw HandlerResultRefused::at($this->method(), $control, 'a lifecycle moment answers no hook');
    }

    public function result(mixed $value): mixed
    {
        if ($value !== null) {
            throw HandlerResultRefused::at($this->method(), $value, 'a moment answers commands, facts or nothing');
        }

        return null;
    }

    public function finish(mixed $reply): mixed
    {
        return null;
    }

    public function during(Closure $work): mixed
    {
        return $work();
    }
}
