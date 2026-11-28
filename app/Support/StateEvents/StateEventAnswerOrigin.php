<?php

declare(strict_types=1);

namespace App\Support\StateEvents;

use App\Bus\Contracts\AnswerOrigin;
use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Command;
use App\Contracts\Events\Event;
use App\Hooks\Enums\AnswerType;
use App\Stacks\AgentState;
use App\Stacks\Decisions\ContextLine;
use App\Stacks\Decisions\MessageLine;
use App\Stacks\Exceptions\StateAnswerRefused;
use App\Stacks\KeptChild;
use App\Support\Decisions\Decision;
use App\Values\StackTarget;
use Closure;

/**
 * A state's method for a fact as an answer origin: it keeps the commands, facts and states it answered with, in order,
 * for the guarded delivery to run under the method's captured origin; at most a limit of them, the terminal value not
 * counted. A delegate is the empty answer; any other hook control or value is refused, naming the method.
 */
final class StateEventAnswerOrigin implements AnswerOrigin
{
    /**
     * @var list<Command<mixed>|Event|AgentState>
     */
    private array $effects = [];

    public function __construct(
        private readonly string $method,
        private readonly StackTarget $target,
        private readonly int $mostEffects,
    ) {}

    public function method(): string
    {
        return $this->method;
    }

    public function isCommand(): bool
    {
        return false;
    }

    /**
     * The command is kept for the guarded delivery, which checks its origin under the command's own locks.
     */
    public function child(Command $command): ChildOperation
    {
        return new KeptChild(function () use ($command): null {
            $this->keep($command);

            return null;
        });
    }

    public function assertEffectAllowed(Event|AgentState $effect): void
    {
        $this->keep($effect);
    }

    public function pushTarget(): StackTarget
    {
        return $this->target;
    }

    /**
     * @throws StateAnswerRefused
     */
    public function recordControl(Decision|ContextLine|MessageLine $control): void
    {
        if ($control instanceof Decision && $control->answerType() === AnswerType::Delegate) {
            return;
        }

        throw StateAnswerRefused::notAnEffect($this->method, $control);
    }

    /**
     * @throws StateAnswerRefused
     */
    public function result(mixed $value): mixed
    {
        if ($value !== null) {
            throw StateAnswerRefused::notAnEffect($this->method, $value);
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

    /**
     * The commands, facts and states the method answered with, in order.
     *
     * @return list<Command<mixed>|Event|AgentState>
     */
    public function effects(): array
    {
        return $this->effects;
    }

    /**
     * @throws StateAnswerRefused
     */
    private function keep(Command|Event|AgentState $effect): void
    {
        $this->effects[] = $effect;

        if (count($this->effects) > $this->mostEffects) {
            throw StateAnswerRefused::tooMany($this->method, count($this->effects), $this->mostEffects);
        }
    }
}
