<?php

declare(strict_types=1);

namespace App\Stacks;

use App\Bus\Contracts\AnswerOrigin;
use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Command;
use App\Contracts\Events\Event;
use App\Hooks\Enums\AnswerType;
use App\Stacks\Decisions\ContextLine;
use App\Stacks\Decisions\MessageLine;
use App\Stacks\Exceptions\HookAnswerRefused;
use App\Support\Decisions\Decision;
use App\Values\StackTarget;
use Closure;

/**
 * One state's hook method as an answer origin: it keeps its one decision, delegate unless it gave one, its lines, the
 * commands and facts it answered with and the states it pushes, in their order, for the walk to answer with. A second
 * decision, an allow and any plain value are refused.
 */
final class HookAnswerOrigin implements AnswerOrigin
{
    private Decision|null $decision = null;

    /**
     * @var list<ContextLine|MessageLine>
     */
    private array $lines = [];

    /**
     * @var list<Command<mixed>|Event>
     */
    private array $effects = [];

    /**
     * @var list<AgentState>
     */
    private array $pushes = [];

    public function __construct(
        private readonly string $state,
        private readonly string $hook,
        private readonly StackTarget $target,
    ) {}

    public function method(): string
    {
        return "{$this->state}::{$this->hook}";
    }

    public function isCommand(): bool
    {
        return false;
    }

    /**
     * A hook's command is kept for the walk's answer and replies nothing.
     */
    public function child(Command $command): ChildOperation
    {
        return new KeptChild(function () use ($command): null {
            $this->effects[] = $command;

            return null;
        });
    }

    public function assertEffectAllowed(Event|AgentState $effect): void
    {
        if ($effect instanceof AgentState) {
            $this->pushes[] = $effect;

            return;
        }

        $this->effects[] = $effect;
    }

    public function pushTarget(): StackTarget
    {
        return $this->target;
    }

    /**
     * @throws HookAnswerRefused
     */
    public function recordControl(Decision|ContextLine|MessageLine $control): void
    {
        if (! $control instanceof Decision) {
            $this->lines[] = $control;

            return;
        }

        if ($this->decision !== null) {
            throw HookAnswerRefused::secondDecision($this->state, $this->hook);
        }

        if ($control->answerType() === AnswerType::Allow) {
            throw HookAnswerRefused::allowIsPassing($this->state, $this->hook);
        }

        $this->decision = $control;
    }

    /**
     * @throws HookAnswerRefused
     */
    public function result(mixed $value): mixed
    {
        if ($value !== null) {
            throw HookAnswerRefused::notAnAnswer($this->state, $this->hook, get_debug_type($value));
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
     * What the hook answered: its decision, delegate unless it gave one, and the parts it gave, in order.
     */
    public function answer(): StateAnswer
    {
        return StateAnswer::kept(
            $this->state,
            $this->hook,
            $this->decision ?? Decision::delegate(),
            $this->lines,
            $this->effects,
            $this->pushes,
        );
    }
}
