<?php

declare(strict_types=1);

namespace App\Bus\Answers;

use App\Bus\Contracts\AnswerOrigin;
use App\Bus\Contracts\Command;
use App\Bus\Enums\AnswerSlot;
use App\Bus\Exceptions\ChildDispatchFailed;
use App\Bus\Exceptions\DroppedAnswerOrigin;
use App\Bus\Exceptions\HandlerAnswerRefused;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Decisions\ContextLine;
use App\States\Decisions\Decision;
use App\States\Decisions\MessageLine;
use Throwable;

/**
 * The one place a producer's parts are told apart: a command runs now or at the attempt's end, a fact takes its place
 * in the ordered stream, a pending state is queued, a hook's control is recorded and a plain value is the result.
 */
final readonly class AnswerFrame
{
    public function __construct(private AnswerOrigin $origin, private AnswerWork $work) {}

    /**
     * Accepts one part in its slot and answers what the producer is sent back: a child's reply, or null.
     *
     * @throws HandlerAnswerRefused
     * @throws ChildDispatchFailed
     */
    public function accept(mixed $part, AnswerSlot $slot): mixed
    {
        $this->work->charge($this->origin, $part);

        return match (true) {
            $part instanceof HandlerAnswer => $this->acceptAnswer($part, $slot),
            $part instanceof Command => $this->acceptCommand($part, $slot),
            $part instanceof AfterCommit => $this->acceptFact($part->event, $part, $slot),
            $part instanceof Event => $this->acceptFact($part, $part, $slot),
            $part instanceof AgentState => $this->acceptState($part, $slot),
            $part instanceof Decision, $part instanceof ContextLine, $part instanceof MessageLine => $this->acceptControl($part, $slot),
            default => $this->acceptValue($part, $slot),
        };
    }

    public function finish(mixed $reply): mixed
    {
        return $this->origin->finish($reply);
    }

    /**
     * @param  HandlerAnswer<mixed>  $answer
     */
    private function acceptAnswer(HandlerAnswer $answer, AnswerSlot $slot): mixed
    {
        if ($slot !== AnswerSlot::Returned || ! $this->origin->isCommand()) {
            throw $this->refuse($answer, 'only a command handler returns a business result');
        }

        $result = $this->accept($answer->result, AnswerSlot::Business);

        foreach ($answer->effects as $effect) {
            $this->accept($effect, AnswerSlot::Deferred);
        }

        return $result;
    }

    /**
     * @param  Command<mixed>  $command
     */
    private function acceptCommand(Command $command, AnswerSlot $slot): mixed
    {
        if ($slot === AnswerSlot::Business) {
            throw $this->refuse($command, 'a command is no business result');
        }

        $child = $this->origin->child($command);

        if ($slot === AnswerSlot::Deferred) {
            $this->work->enqueueCommand($this->origin, $child);

            return null;
        }

        try {
            return $child->execute();
        } catch (DroppedAnswerOrigin|HandlerAnswerRefused $failure) {
            throw $failure;
        } catch (Throwable $failure) {
            throw $this->thrownFailure($slot, $failure);
        }
    }

    private function acceptFact(Event $event, Event|AfterCommit $part, AnswerSlot $slot): null
    {
        if ($slot === AnswerSlot::Business) {
            throw $this->refuse($part, 'a fact is no business result');
        }

        $this->origin->assertEffectAllowed($event);
        $this->work->enqueueEvent($this->origin, $event);

        return null;
    }

    private function acceptState(AgentState $state, AnswerSlot $slot): null
    {
        if ($slot === AnswerSlot::Business) {
            throw $this->refuse($state, 'a state is no business result');
        }

        $this->origin->assertEffectAllowed($state);
        $this->work->enqueuePush($this->origin, $state);

        return null;
    }

    private function acceptControl(Decision|ContextLine|MessageLine $control, AnswerSlot $slot): null
    {
        if (! $slot->acceptsControl()) {
            throw $this->refuse($control, 'a hook control is no deferred effect or business result');
        }

        $this->origin->recordControl($control);

        return null;
    }

    private function acceptValue(mixed $value, AnswerSlot $slot): mixed
    {
        if ($slot->givesResult()) {
            return $this->origin->result($value);
        }

        if ($value === null && $slot === AnswerSlot::Yielded) {
            return null;
        }

        throw $this->refuse($value, is_array($value) ? 'an array of effects' : 'not an effect');
    }

    private function refuse(mixed $part, string $reason): HandlerAnswerRefused
    {
        return HandlerAnswerRefused::at($this->origin->method(), $part, $reason);
    }

    private function thrownFailure(AnswerSlot $slot, Throwable $failure): Throwable
    {
        if ($slot !== AnswerSlot::Yielded) {
            return $failure;
        }

        return new ChildDispatchFailed($failure);
    }
}
