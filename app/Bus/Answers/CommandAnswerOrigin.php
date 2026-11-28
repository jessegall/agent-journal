<?php

declare(strict_types=1);

namespace App\Bus\Answers;

use App\Bus\Contracts\AnswerOrigin;
use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Command;
use App\Bus\Exceptions\HandlerAnswerRefused;
use App\Contracts\Events\Event;
use App\Stacks\AgentState;
use App\Stacks\Decisions\ContextLine;
use App\Stacks\Decisions\MessageLine;
use App\Support\Decisions\Decision;
use Closure;

/**
 * A command handler as an answer origin: its result is its command's public value, which PHPStan checks against
 * Command<TResult>; its children run as its own actor or through their audited edge; a hook's control is refused.
 */
final readonly class CommandAnswerOrigin implements AnswerOrigin
{
    public function __construct(private string $method, private ChildCommands $children) {}

    public function method(): string
    {
        return $this->method;
    }

    public function isCommand(): bool
    {
        return true;
    }

    public function child(Command $command): ChildOperation
    {
        return $this->children->declare($this->method, $command);
    }

    public function assertEffectAllowed(Event|AgentState $effect): void {}

    public function recordControl(Decision|ContextLine|MessageLine $control): void
    {
        throw HandlerAnswerRefused::at($this->method, $control, 'a command handler gives no hook control');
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
