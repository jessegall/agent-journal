<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\ResultOrigin;
use App\Bus\Exceptions\HandlerResultRefused;
use App\Bus\Results\HandlerResult;
use App\Bus\Results\ResultFrame;
use App\Bus\Results\ResultWork;
use App\Drivers\Hooks\Enums\ReplyType;
use App\States\Behaviors\Behaviour;
use App\States\Concerns\NamesReplyMethod;
use App\States\Contracts\Events\Event;
use App\States\Data\StackTarget;
use App\States\Decisions\ContextLine;
use App\States\Decisions\MessageLine;
use App\States\Decisions\StateReplyDecision;
use App\States\Exceptions\StateReplyRefused;
use Closure;

/**
 * A state's method for a fact or a moment of its frame's life as an answer origin: it keeps the commands, facts and
 * states it answered with, in order, for its caller to run; at most a limit of them, the terminal value not counted.
 * A delegate is the empty answer; any other hook control or value is refused, naming the method.
 */
final class KeptReplyOrigin implements ResultOrigin
{
    use NamesReplyMethod;

    /**
     * @var list<Command<mixed>|Event|AgentState>
     */
    private array $effects = [];

    private function __construct(
        private readonly StateParticipant $receiver,
        private readonly string $method,
        private readonly int $mostEffects,
    ) {}

    /**
     * The origin of the method after its answer was driven through the answer frame, keeping at most the limit.
     *
     * @throws StateReplyRefused
     * @throws HandlerResultRefused when it answered an array
     */
    public static function replying(mixed $reply, StateParticipant $receiver, string $method, int $mostEffects): self
    {
        $origin = new self($receiver, $method, $mostEffects);
        HandlerResult::drive(new ResultFrame($origin, ResultWork::keptByOrigin()), $reply);

        return $origin;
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
        return new KeptChild(fn (): null => $this->keepCommand($command));
    }

    public function assertEffectAllowed(Event|AgentState $effect): void
    {
        Behaviour::assertEffectAllowed($this->receiver, $effect, $this->method());

        $this->keep($effect);
    }

    /**
     * Its states are kept, never queued, so no stack is asked of it.
     */
    public function pushTarget(): StackTarget
    {
        throw HandlerResultRefused::at($this->method(), null, 'a kept answer queues no push');
    }

    /**
     * @throws StateReplyRefused
     */
    public function recordControl(StateReplyDecision|ContextLine|MessageLine $control): void
    {
        if ($this->isDelegatedDecision($control)) {
            return;
        }

        throw StateReplyRefused::notAnEffect($this->method(), $control);
    }

    /**
     * @throws StateReplyRefused
     */
    public function result(mixed $value): mixed
    {
        if ($value !== null) {
            throw StateReplyRefused::notAnEffect($this->method(), $value);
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
     * @param  Command<mixed>|Event|AgentState  $effect
     *
     * @throws StateReplyRefused
     */
    private function keep(Command|Event|AgentState $effect): void
    {
        $this->effects[] = $effect;

        if ($this->exceedsEffectLimit()) {
            throw StateReplyRefused::tooMany($this->method(), count($this->effects), $this->mostEffects);
        }
    }

    /**
     * @param  Command<mixed>  $command
     */
    private function keepCommand(Command $command): null
    {
        $this->keep($command);

        return null;
    }

    private function exceedsEffectLimit(): bool
    {
        return count($this->effects) > $this->mostEffects;
    }

    /** @phpstan-assert-if-true =\App\States\Decisions\StateReplyDecision $control */
    private function isDelegatedDecision(
        \App\States\Decisions\ContextLine|\App\States\Decisions\MessageLine|\App\States\Decisions\StateReplyDecision $control,
    ): bool
    {
        return $control instanceof StateReplyDecision && $control->replyType() === ReplyType::Delegate;
    }
}
