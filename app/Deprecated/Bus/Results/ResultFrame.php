<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Results;

use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\ResultOrigin;
use App\Deprecated\Bus\Enums\ResultSlot;
use App\Deprecated\Bus\Exceptions\ChildDispatchFailed;
use App\Deprecated\Bus\Exceptions\DroppedResultOrigin;
use App\Deprecated\Bus\Exceptions\HandlerResultRefused;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\MessageLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Throwable;
use App\Deprecated\Bus\Results\ResultWork;
use App\Deprecated\Bus\Results\HandlerResult;
use App\Deprecated\Bus\Results\AfterCommit;

/**
 * The one place a producer's parts are told apart: a command runs now or at the attempt's end, a fact takes its place
 * in the ordered stream, a pending state is queued, a hook's control is recorded and a plain value is the result.
 *
 * @deprecated
 */
final readonly class ResultFrame
{
    public function __construct(private ResultOrigin $origin, private ResultWork $work) {}

    /**
     * Accepts one part in its slot and answers what the producer is sent back: a child's reply, or null.
     *
     * @throws HandlerResultRefused
     * @throws ChildDispatchFailed
     */
    public function accept(mixed $piece, ResultSlot $slot): mixed
    {
        $this->work->charge($this->origin, $piece);

        return match (true) {
            $piece instanceof HandlerResult => $this->acceptResult($piece, $slot),
            $piece instanceof Command => $this->acceptCommand($piece, $slot),
            $piece instanceof AfterCommit => $this->acceptAfterCommit($piece, $slot),
            $piece instanceof ShouldQueueAfterCommit => $this->acceptQueuedJob($piece, $slot),
            $piece instanceof Event => $this->acceptFact($piece, $piece, $slot),
            $piece instanceof AgentState => $this->acceptState($piece, $slot),
            $piece instanceof StateReplyDecision, $piece instanceof ContextLine, $piece instanceof MessageLine => $this->acceptControl($piece, $slot),
            default => $this->acceptValue($piece, $slot),
        };
    }

    public function finish(mixed $reply): mixed
    {
        return $this->origin->finish($reply);
    }

    /**
     * @param  HandlerResult<mixed>  $handlerResult
     */
    private function acceptResult(HandlerResult $handlerResult, ResultSlot $slot): mixed
    {
        if ($this->hasNoReturnedCommandValue($slot)) {
            throw $this->refuse($handlerResult, 'only a command handler returns a business result');
        }

        $result = $this->accept($handlerResult->result, ResultSlot::Business);

        foreach ($handlerResult->effects as $effect) {
            $this->accept($effect, ResultSlot::Deferred);
        }

        return $result;
    }

    /**
     * @param  Command<mixed>  $command
     */
    private function acceptCommand(Command $command, ResultSlot $slot): mixed
    {
        if ($slot === ResultSlot::Business) {
            throw $this->refuse($command, 'a command is no business result');
        }

        $child = $this->origin->child($command);

        if ($slot === ResultSlot::Deferred) {
            $this->work->enqueueCommand($this->origin, $child);

            return null;
        }

        try {
            return $child->execute();
        } catch (DroppedResultOrigin|HandlerResultRefused $failure) {
            throw $failure;
        } catch (Throwable $failure) {
            throw $this->thrownFailure($slot, $failure);
        }
    }

    private function acceptAfterCommit(AfterCommit $piece, ResultSlot $slot): null
    {
        if ($this->hasEventEffect($piece)) {
            return $this->acceptFact($piece->effect, $piece, $slot);
        }

        if ($slot === ResultSlot::Business) {
            throw $this->refuse($piece, 'an after-commit effect is no business result');
        }

        $this->work->enqueueAfterCommit($this->origin, $this->deferredWork($piece->effect));

        return null;
    }

    /**
     * A job that queues itself once the transaction commits, yielded bare.
     */
    private function acceptQueuedJob(ShouldQueueAfterCommit $job, ResultSlot $slot): null
    {
        if ($slot === ResultSlot::Business) {
            throw $this->refuse($job, 'a queued job is no business result');
        }

        $this->work->enqueueAfterCommit($this->origin, $job);

        return null;
    }

    /** @param Command<mixed>|ShouldQueue $effect */
    private function deferredWork(Command|ShouldQueue $effect): ChildOperation|ShouldQueue
    {
        if ($this->isCommand($effect)) {
            return $this->origin->child($effect);
        }

        return $effect;
    }

    private function acceptFact(Event $event, Event|AfterCommit $piece, ResultSlot $slot): null
    {
        if ($slot === ResultSlot::Business) {
            throw $this->refuse($piece, 'a fact is no business result');
        }

        $this->origin->assertEffectAllowed($event);
        $this->work->enqueueEvent($this->origin, $event);

        return null;
    }

    private function acceptState(AgentState $state, ResultSlot $slot): null
    {
        if ($slot === ResultSlot::Business) {
            throw $this->refuse($state, 'a state is no business result');
        }

        $this->origin->assertEffectAllowed($state);
        $this->work->enqueuePush($this->origin, $state);

        return null;
    }

    private function acceptControl(StateReplyDecision|ContextLine|MessageLine $control, ResultSlot $slot): null
    {
        if (! $slot->acceptsControl()) {
            throw $this->refuse($control, 'a hook control is no deferred effect or business result');
        }

        $this->origin->recordControl($control);

        return null;
    }

    private function acceptValue(mixed $value, ResultSlot $slot): mixed
    {
        if ($slot->givesResult()) {
            return $this->origin->result($value);
        }

        if ($this->isEmptyYield($value, $slot)) {
            return null;
        }

        throw $this->refuse($value, is_array($value) ? 'an array of effects' : 'not an effect');
    }

    private function refuse(mixed $piece, string $reason): HandlerResultRefused
    {
        return HandlerResultRefused::at($this->origin->method(), $piece, $reason);
    }

    private function thrownFailure(ResultSlot $slot, Throwable $failure): Throwable
    {
        if ($slot !== ResultSlot::Yielded) {
            return $failure;
        }

        return new ChildDispatchFailed($failure);
    }

    /**
     * @param  Command<*>|ShouldQueue  $effect
     *
     * @phpstan-assert-if-true Command<mixed> $effect
     */
    private function isCommand(Command|ShouldQueue $effect): bool
    {
        return $effect instanceof Command;
    }

    private function hasNoReturnedCommandValue(ResultSlot $slot): bool
    {
        return $slot !== ResultSlot::Returned || ! $this->origin->isCommand();
    }

    /** @phpstan-assert-if-true Event $piece->effect */
    private function hasEventEffect(AfterCommit $piece): bool
    {
        return $piece->effect instanceof Event;
    }

    /** @phpstan-assert-if-true =null $value */
    private function isEmptyYield(mixed $value, ResultSlot $slot): bool
    {
        return $value === null && $slot === ResultSlot::Yielded;
    }
}
