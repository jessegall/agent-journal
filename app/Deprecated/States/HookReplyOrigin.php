<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\ResultOrigin;
use App\Deprecated\Bus\Exceptions\HandlerResultRefused;
use App\Deprecated\Bus\Results\HandlerResult;
use App\Deprecated\Bus\Results\ResultFrame;
use App\Deprecated\Bus\Results\ResultWork;
use App\Deprecated\States\Behaviors\Behaviour;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\HookReplyCommand;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\MessageLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Exceptions\HookReplyRefused;
use Closure;
use Generator;
use PhpOption\Option;
use App\Deprecated\States\StateParticipant;
use App\Deprecated\States\KeptChild;
use App\Deprecated\States\AgentState;

/**
 * One state's hook method as an answer origin and its answer: it keeps its one decision, if it gave one,
 * its lines, the commands and facts it answered with and the states it pushes, in their order, for the walk to answer
 * with. A second decision and any plain value are refused.
 *
 * @deprecated
 */
final class HookReplyOrigin implements ResultOrigin
{
    private StateReplyDecision|null $decision = null;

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
        private readonly StateParticipant $receiver,
        private readonly string $hook,
        private readonly StackTarget $target,
        private readonly Closure $declareChild,
    ) {}

    public function method(): string
    {
        $class = $this->receiver::class;

        return "{$class}::{$this->hook}";
    }

    public function isCommand(): bool
    {
        return false;
    }

    /**
     * A hook's command is kept for the walk's answer and replies nothing; a command the reply depends on runs now.
     */
    public function child(Command $command): ChildOperation
    {
        if ($this->isNeededForReply($command)) {
            return ($this->declareChild)($command);
        }

        return new KeptChild(fn (): null => $this->keepEffect($command));
    }

    /**
     * @param  Command<mixed>  $command
     *
     * @phpstan-assert-if-true HookReplyCommand $command
     */
    private function isNeededForReply(Command $command): bool
    {
        return $command instanceof HookReplyCommand;
    }

    public function assertEffectAllowed(Event|AgentState $effect): void
    {
        Behaviour::assertEffectAllowed($this->receiver, $effect, $this->method());

        if ($this->isAgentState($effect)) {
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
     * @throws HookReplyRefused
     */
    public function recordControl(StateReplyDecision|ContextLine|MessageLine $control): void
    {
        if (! $this->isStateReplyDecision($control)) {
            $this->lines[] = $control;

            return;
        }

        if ($this->decision !== null) {
            throw HookReplyRefused::secondDecision($this->receiver::class, $this->hook);
        }

        $this->decision = $control;
    }

    /**
     * @throws HookReplyRefused
     */
    public function result(mixed $value): mixed
    {
        if ($value !== null) {
            throw HookReplyRefused::notAnReply($this->receiver::class, $this->hook, $value);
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
     * or the parts it yielded, one decision among them. Several parts are only ever yielded: an array or another
     * iterable that is no generator is refused.
     *
     * @param  Closure(Command<mixed>): ChildOperation  $declareChild  declares a child the reply needs now
     *
     * @throws HookReplyRefused
     * @throws HandlerResultRefused when it answered an array, another iterable or a part no hook gives
     */
    public static function replying(
        mixed $returned,
        StateParticipant $receiver,
        string $hook,
        StackTarget $target,
        Closure $declareChild,
    ): self {
        if (self::isImmediateIterable($returned)) {
            throw HookReplyRefused::notAnReply($receiver::class, $hook, $returned);
        }

        $origin = new self($receiver, $hook, $target, $declareChild);

        HandlerResult::drive(new ResultFrame($origin, ResultWork::keptByOrigin()), $returned);

        return $origin;
    }

    /**
     * The hook's one decision; none when it gave none, which the walk reads as delegating.
     *
     * @return Option<StateReplyDecision>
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
     * @param  Command<mixed>  $command
     */
    private function keepEffect(Command $command): null
    {
        $this->effects[] = $command;

        return null;
    }

    /** @phpstan-assert-if-true AgentState $effect */
    private function isAgentState(Event|AgentState $effect): bool
    {
        return $effect instanceof AgentState;
    }

    /** @phpstan-assert-if-true StateReplyDecision $control */
    private function isStateReplyDecision(
        StateReplyDecision|ContextLine|MessageLine $control,
    ): bool {
        return $control instanceof StateReplyDecision;
    }

    /** @phpstan-assert-if-true !=\Generator $returned */
    private static function isImmediateIterable(mixed $returned): bool
    {
        return is_iterable($returned) && ! $returned instanceof Generator;
    }
}
