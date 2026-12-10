<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Results;

use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\ResultOrigin;
use App\Deprecated\Bus\Exceptions\HandlerResultRefused;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\MessageLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use Closure;
use App\Deprecated\Bus\Results\ChildCommandDeclaration;

/**
 * A command handler, held work or a required transaction listener as an answer origin: its result is its public
 * value, which PHPStan checks against Command<TResult> for a handler; its children run as its own actor or through
 * their audited edge; a hook's control is refused. Only a handler's return may carry a business result.
 *
 * @deprecated
 */
final readonly class HandlerResultOrigin implements ResultOrigin
{
    private function __construct(private string $method, private bool $isCommand, private ChildCommandDeclaration $children) {}

    public static function forHandler(string $method, ChildCommandDeclaration $children): self
    {
        return new self($method, true, $children);
    }

    /**
     * A required transaction listener or a held callback: its parts are effects, its return no business result.
     */
    public static function forListener(string $method, ChildCommandDeclaration $children): self
    {
        return new self($method, false, $children);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isCommand(): bool
    {
        return $this->isCommand;
    }

    public function child(Command $command): ChildOperation
    {
        return $this->children->declare($command);
    }

    /**
     * A handler, listener or held callback has no stack of its own: a pending state is a hook's or a moment's part.
     */
    public function assertEffectAllowed(Event|AgentState $effect): void
    {
        if ($this->isAgentState($effect)) {
            throw HandlerResultRefused::at($this->method, $effect, 'only a hook or a moment pushes a state');
        }
    }

    public function pushTarget(): StackTarget
    {
        throw HandlerResultRefused::at($this->method, null, 'only a hook or a moment pushes a state');
    }

    public function recordControl(StateReplyDecision|ContextLine|MessageLine $control): void
    {
        throw HandlerResultRefused::at($this->method, $control, 'only a hook gives a hook control');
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

    /** @phpstan-assert-if-true AgentState $effect */
    private function isAgentState(Event|AgentState $effect): bool
    {
        return $effect instanceof AgentState;
    }
}
