<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Answers\AnswerFrame;
use App\Bus\Answers\AnswerWork;
use App\Bus\Answers\HandlerAnswer;
use App\Bus\Contracts\AnswerOrigin;
use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Command;
use App\Bus\Exceptions\HandlerAnswerRefused;
use App\Contracts\Events\Event;
use App\Drivers\Hooks\Enums\AnswerType;
use App\States\Decisions\ContextLine;
use App\States\Decisions\MessageLine;
use App\States\Exceptions\HookAnswerRefused;
use App\Support\Decisions\Decision;
use App\Values\StackTarget;
use Closure;
use Generator;
use PhpOption\Option;
use Traversable;

/**
 * One state's hook method as an answer origin and its answer: it keeps its one decision, if it gave one,
 * its lines, the commands and facts it answered with and the states it pushes, in their order, for the walk to answer
 * with. A second decision, an allow and any plain value are refused.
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

    private function __construct(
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
     * The origin of the state's hook method after its answer was driven through the answer frame: nothing, one part,
     * or the parts it yielded, one decision among them. A traversable that is no generator is read as one, lazily,
     * here at the state's entry.
     *
     * @throws HookAnswerRefused
     * @throws HandlerAnswerRefused when it answered an array or a part no hook gives
     */
    public static function answering(mixed $returned, string $state, string $hook, StackTarget $target): self
    {
        $origin = new self($state, $hook, $target);

        $parts = $returned instanceof Traversable && ! $returned instanceof Generator
            ? self::stateParts($returned)
            : $returned;

        HandlerAnswer::drive(new AnswerFrame($origin, AnswerWork::keptByOrigin()), $parts);

        return $origin;
    }

    /**
     * The hook's one decision; none when it gave none, which the walk reads as delegating.
     *
     * @return Option<Decision>
     */
    public function decision(): Option
    {
        return Option::fromValue($this->decision);
    }

    /**
     * @return list<ContextLine|MessageLine>
     */
    public function lines(): array
    {
        return $this->lines;
    }

    /**
     * The commands and facts the hook answered with, in order.
     *
     * @return list<Command<mixed>|Event>
     */
    public function effects(): array
    {
        return $this->effects;
    }

    /**
     * @return list<AgentState>
     */
    public function pushes(): array
    {
        return $this->pushes;
    }

    /**
     * @param  Traversable<mixed>  $parts
     * @return Generator<int, mixed, mixed, null>
     */
    private static function stateParts(Traversable $parts): Generator
    {
        foreach ($parts as $part) {
            yield $part;
        }

        return null;
    }
}
