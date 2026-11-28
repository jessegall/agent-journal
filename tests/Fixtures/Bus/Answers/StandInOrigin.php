<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Answers;

use App\Bus\Contracts\AnswerOrigin;
use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Command;
use App\Contracts\Events\Event;
use App\Stacks\AgentState;
use App\Stacks\Decisions\ContextLine;
use App\Stacks\Decisions\MessageLine;
use App\Support\Decisions\Decision;
use App\Values\StackTarget;
use Closure;

/**
 * The producer of a unit test: a command handler or a hook named StandIn::handle, whose children answer what the test
 * gives, and which keeps the commands it ran, the effects it allowed and the controls it recorded.
 */
final class StandInOrigin implements AnswerOrigin
{
    public const string METHOD = 'StandIn::handle';

    /**
     * @var list<Command<mixed>>
     */
    public array $ran = [];

    /**
     * @var list<Event|AgentState>
     */
    public array $allowed = [];

    /**
     * @var list<Decision|ContextLine|MessageLine>
     */
    public array $controls = [];

    /**
     * @param  Closure(Command<mixed>): mixed  $childReply
     */
    public function __construct(private readonly bool $isCommand, private readonly Closure $childReply) {}

    public function method(): string
    {
        return self::METHOD;
    }

    public function isCommand(): bool
    {
        return $this->isCommand;
    }

    public function child(Command $command): ChildOperation
    {
        return new StandInChild(function () use ($command): mixed {
            $this->ran[] = $command;

            return ($this->childReply)($command);
        });
    }

    public function assertEffectAllowed(Event|AgentState $effect): void
    {
        $this->allowed[] = $effect;
    }

    public function pushTarget(): StackTarget
    {
        return new StackTarget('agent', 'session');
    }

    public function recordControl(Decision|ContextLine|MessageLine $control): void
    {
        $this->controls[] = $control;
    }

    public function result(mixed $value): mixed
    {
        return $value;
    }

    public function finish(mixed $reply): mixed
    {
        return $reply;
    }

    public function during(Closure $work): mixed
    {
        return $work();
    }
}
