<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Answers\ChildCommands;
use App\Bus\Contracts\AnswerOrigin;
use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Command;
use App\Bus\Exceptions\HandlerAnswerRefused;
use App\States\Contracts\Events\Event;
use App\States\Data\StackTarget;
use App\States\Decisions\ContextLine;
use App\States\Decisions\MessageLine;
use App\Support\Decisions\Decision;
use Closure;

/**
 * A state's lifecycle method, onEnter, onResume or onExit, as an answer origin: its commands run now in the same unit,
 * its facts take their place in the stream, a state it pushes goes onto its own stack; a hook control or a value is
 * refused, naming the method.
 */
final readonly class MomentAnswerOrigin implements AnswerOrigin
{
    public function __construct(
        private string $method,
        private StackTarget $target,
        private ChildCommands $children,
    ) {}

    public function method(): string
    {
        return $this->method;
    }

    public function isCommand(): bool
    {
        return false;
    }

    public function child(Command $command): ChildOperation
    {
        return $this->children->declare($this->method, $command);
    }

    public function assertEffectAllowed(Event|AgentState $effect): void {}

    public function pushTarget(): StackTarget
    {
        return $this->target;
    }

    public function recordControl(Decision|ContextLine|MessageLine $control): void
    {
        throw HandlerAnswerRefused::at($this->method, $control, 'a lifecycle moment answers no hook');
    }

    public function result(mixed $value): mixed
    {
        if ($value !== null) {
            throw HandlerAnswerRefused::at($this->method, $value, 'a moment answers commands, facts or nothing');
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
