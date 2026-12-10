<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\ResultOrigin;
use App\Bus\Exceptions\HandlerResultRefused;
use App\Bus\Results\ChildCommandDeclaration;
use App\States\Behaviors\Behaviour;
use App\States\Concerns\NamesReplyMethod;
use App\States\Contracts\Events\Event;
use App\States\Data\StackTarget;
use App\States\Decisions\ContextLine;
use App\States\Decisions\MessageLine;
use App\States\Decisions\StateReplyDecision;
use Closure;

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
