<?php

declare(strict_types=1);

namespace App\Stacks;

use App\Bus\Answers\AnswerFrame;
use App\Bus\Answers\AnswerWork;
use App\Bus\Answers\HandlerAnswer;
use App\Bus\Contracts\Command;
use App\Bus\Exceptions\HandlerAnswerRefused;
use App\Contracts\Events\Event;
use App\Hooks\Contracts\HookDecider;
use App\Hooks\Enums\AnswerType;
use App\Stacks\Decisions\ContextLine;
use App\Stacks\Decisions\MessageLine;
use App\Stacks\Exceptions\HookAnswerRefused;
use App\Support\Decisions\Decision;
use App\Values\StackTarget;
use Generator;
use Traversable;

/**
 * What one state answered a hook: its one decision, delegate unless it gave one, the lines it added, the commands and
 * events it answered with and the states it asks to push onto its stack, each in its order.
 */
final readonly class StateAnswer implements HookDecider
{
    /**
     * @param  list<ContextLine|MessageLine>  $lines
     * @param  list<Command<mixed>|Event>  $effects
     * @param  list<AgentState>  $pushes
     */
    private function __construct(
        public string $state,
        public string $hook,
        public Decision $decision,
        public array $lines = [],
        public array $effects = [],
        public array $pushes = [],
    ) {}

    /**
     * The answer from what the state's method returned, driven through the answer frame: nothing, one part, or the
     * parts it yielded, one decision among them, delegate unless it gave one. A traversable that is no generator is
     * read as one, lazily, here at the state's entry.
     *
     * @throws HookAnswerRefused
     * @throws HandlerAnswerRefused when it answered an array or a part no hook gives
     */
    public static function driven(mixed $returned, string $state, string $hook, StackTarget $target): self
    {
        $origin = new HookAnswerOrigin($state, $hook, $target);
        $parts = $returned instanceof Traversable && ! $returned instanceof Generator
            ? self::stateParts($returned)
            : $returned;

        HandlerAnswer::drive(new AnswerFrame($origin, AnswerWork::keptByOrigin()), $parts);

        return $origin->answer();
    }

    /**
     * The answer a hook origin kept.
     *
     * @param  list<ContextLine|MessageLine>  $lines
     * @param  list<Command<mixed>|Event>  $effects
     * @param  list<AgentState>  $pushes
     */
    public static function kept(
        string $state,
        string $hook,
        Decision $decision,
        array $lines,
        array $effects,
        array $pushes,
    ): self {
        return new self($state, $hook, $decision, $lines, $effects, $pushes);
    }

    public function withLine(ContextLine|MessageLine $line): self
    {
        return clone ($this, ['lines' => [...$this->lines, $line]]);
    }

    /**
     * A delegate leaves the answer delegating, so the walk goes on to the state below.
     *
     * @throws HookAnswerRefused when the decision is an allow, which a state never answers
     */
    public function withDecision(Decision $decision): self
    {
        if ($decision->answerType() === AnswerType::Allow) {
            throw HookAnswerRefused::allowIsPassing($this->state, $this->hook);
        }

        if ($decision->answerType() === AnswerType::Delegate) {
            return $this;
        }

        return clone ($this, ['decision' => $decision]);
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
