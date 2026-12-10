<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Drivers\Hooks\Contracts\HookResponder;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\States\Contracts\AcknowledgesContextLine;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\FrameFactory;
use App\Deprecated\States\Contracts\Work\BaseState;
use App\Deprecated\States\Contracts\Work\InstructingState;
use App\Deprecated\States\Contracts\Work\PassiveState;
use App\Deprecated\States\Contracts\Work\WaitingState;
use App\Deprecated\States\Contracts\Work\WorkHold;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\MessageLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Declarations\StateMethodRegistry;
use App\Deprecated\States\Dtos\ContextReceipt;
use App\Deprecated\States\Exceptions\BottomStateCannotFinish;
use App\Deprecated\States\Exceptions\InvalidHookReply;
use App\Deprecated\States\Exceptions\MissingBottomState;
use App\Deprecated\States\Exceptions\StackTooDeep;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\Support\Storage\FrameRecordList;
use Closure;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\States\StateMethodSelector;
use App\Deprecated\States\HookReply;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\StackSnapshot;
use App\Deprecated\States\FrameMoment;
use App\Deprecated\States\HookReplyOrigin;
use App\Deprecated\States\TurnState;

/**
 * The immutable frame order of an agent's stack, with hook decisions collected from its live snapshot.
 *
 * @deprecated
 */
final readonly class AgentStack implements HookResponder
{
    /**
     * The most frames one stack holds, a guard against a state that pushes in a loop; a real stack is a few deep.
     */
    public const int DEPTH_LIMIT = 100;

    /**
     * @param  list<Frame>  $frames  bottom first
     */
    public function __construct(
        private array $frames,
        private FrameFactory $factory,
        private StackTarget $target,
        private StateMethodSelector $selector = new StateMethodSelector(new StateMethodRegistry()),
    ) {}

    /**
     * Asks live frames from the top down until a frame's decision stops the walk.
     *
     * @param  Closure(Command<mixed>): ChildOperation  $declareChild  declares a child a reply needs now
     */
    public function reply(
        HookInput $input,
        AgentTextRenderer $texts,
        Closure $declareChild,
        NativeHookObservation|null $observation = null,
    ): HookReply {
        $bottom = $this->frames[0] ?? null;

        if ($this->hasNoLiveBottom($bottom)) {
            throw MissingBottomState::for($input->methodName());
        }

        $selected = $this->selector->forHook($this, $input);

        return $this->replyFrom($selected, $input, $texts, $declareChild, $observation);
    }

    /**
     * Whether the agent rests: nothing live above its base but passive states, such as the project it works in.
     */
    public function isResting(): bool
    {
        foreach (array_reverse($this->frames) as $frame) {
            if ($this->isActiveFrame($frame)) {
                return $frame->isBottom() || $frame->state instanceof BaseState;
            }
        }

        return true;
    }

    public function hasWaitingTerminalWork(): bool
    {
        foreach ($this->frames as $frame) {
            if ($this->isLiveTurnFrame($frame)) {
                return $frame->state->hasWaitingTerminalWork();
            }
        }

        return false;
    }

    /**
     * Notifies each live state that gives context lines with receipts that the reply held the line of this key.
     */
    public function acknowledgeContextLine(string $receiptKey): void
    {
        foreach ($this->frames as $frame) {
            if ($this->canAcknowledgeContext($frame)) {
                $frame->state->acknowledgeContextLine($receiptKey);
            }
        }
    }

    /**
     * Whether a live state waits on the agent to act.
     */
    public function isWaitingOnAgent(): bool
    {
        foreach ($this->frames as $frame) {
            if ($this->isFrameWaitingOnAgent($frame)) {
                return true;
            }
        }

        return false;
    }

    private function isFrameWaitingOnAgent(Frame $frame): bool
    {
        return $frame->isLive() && $frame->state instanceof WaitingState && $frame->state->isWaitingOnAgent();
    }

    /**
     * Whether a live state holds the agent from new work, such as the hold a Stop put on it.
     */
    public function isHeldFromWork(): bool
    {
        foreach ($this->frames as $frame) {
            if ($this->isLiveHold($frame)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The instruction of the top live state that waits on its agent; a state that does not wait is never asked.
     *
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        foreach (array_reverse($this->frames) as $frame) {
            $state = $frame->state;
            $isRequested = $frame->isLive() && $state instanceof WaitingState && $state->isWaitingOnAgent();

            if ($this->hasRequestedInstructions($isRequested, $state)) {
                return Some::create($state->instruction());
            }
        }

        return None::create();
    }

    /**
     * Whether any frame of the state's type and subject is on the stack, live or finished.
     */
    public function holds(AgentState $state): bool
    {
        $sought = $this->factory->frameOf($state);

        foreach ($this->frames as $frame) {
            if ($frame->isFor($sought)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a frame of the state is on the stack as live work, read for the stack's own agent.
     */
    public function holdsLive(AgentState $state): bool
    {
        return $this->liveFrameFor($state) !== null;
    }

    public function hasCapacity(): bool
    {
        return count($this->frames) < self::DEPTH_LIMIT;
    }

    public function liveFrameFor(AgentState $state): Frame|null
    {
        $sought = $this->factory->frameOf($state);

        return array_find($this->frames, fn (Frame $frame) => $frame->isFor($sought) && $frame->isLive());
    }

    /**
     * The stack with the live frame of the state moved to the top with its own values, so its work is the work in hand
     * again; a stack without such a frame, or whose live top it already is, is left as it is.
     */
    public function withLiveFrameLifted(AgentState $state): self
    {
        $sought = $this->factory->frameOf($state);

        $lifted = array_find(
            $this->frames,
            fn (Frame $frame) => ! $frame->isBottom() && $frame->isLive() && $frame->isFor($sought),
        );

        if ($this->canKeepCurrentTop($lifted)) {
            return $this;
        }

        return clone ($this, ['frames' => [...$this->withoutFrame($lifted)->frames, $lifted]]);
    }

    /**
     * The stack with a state put on top, or this stack when a unique state already holds unfinished work for the same
     * subject or the state's type is switched off. A finished frame of a unique state gives way to the new one; every
     * push passes here, so a refused push stores nothing.
     */
    public function withStateOnTop(AgentState $state): self
    {
        return $this->withFrameOnTop($this->factory->frameOf($state));
    }

    private function withFrameOnTop(Frame $frame): self
    {
        foreach ($this->frames as $held) {
            if (! $held->keepsOneFrameFor($frame)) {
                continue;
            }

            if ($this->shouldKeepFrame($held)) {
                return $this;
            }

            return $this->withoutFrame($held)->withFrameOnTop($frame);
        }

        if (! $frame->isEnabled()) {
            return $this;
        }

        if (! $this->hasCapacity()) {
            throw StackTooDeep::for($this->target->description(), self::DEPTH_LIMIT);
        }

        return clone ($this, ['frames' => [...$this->frames, $frame]]);
    }

    /**
     * The stack without a frame whose work is done; a frame that is already gone changes nothing.
     */
    public function withoutFrame(Frame $frame): self
    {
        if ($frame->isBottom()) {
            throw BottomStateCannotFinish::for($frame->typeKey());
        }

        $kept = array_filter($this->frames, fn (Frame $candidate) => $candidate->id !== $frame->id);

        return clone ($this, ['frames' => array_values($kept)]);
    }

    /**
     * The stack without the finished or switched-off frames exposed at its physical top, down to the first live one.
     * A frame that is not live under a live one is only passed over by a walk, never removed: skipping is not popping.
     */
    public function withoutExposedInactive(): self
    {
        $frames = $this->frames;

        foreach (array_reverse($this->frames) as $frame) {
            if ($this->survivesCleanup($frame)) {
                break;
            }

            array_pop($frames);
        }

        return clone ($this, ['frames' => $frames]);
    }

    /**
     * The stack after a frame's explicit pop: without the frame, then without the inactive frames that pop exposed.
     */
    public function poppedOf(Frame $frame): self
    {
        return $this->withoutFrame($frame)->withoutExposedInactive();
    }

    /**
     * The commands and events the states answer the moments of the change since the snapshot with: exits, entries,
     * then the resume.
     *
     * @return list<Command<mixed>|Event>
     */
    public function lifecycleEffectsSince(StackSnapshot $before): array
    {
        $effects = array_map(fn (FrameMoment $moment) => $moment->effects(), $before->momentsOf($this));

        return array_merge([], ...$effects);
    }

    /**
     * Which frames the stack holds and which are live now, to read the lifecycle moments of a change against.
     */
    public function snapshot(): StackSnapshot
    {
        $live = [];

        foreach ($this->frames as $frame) {
            if ($frame->isLive()) {
                $live[$frame->id] = $frame;
            }
        }

        return new StackSnapshot($this->frameIds(), $live, $this->top()->id);
    }

    /**
     * @return list<Frame> bottom first
     */
    public function frames(): array
    {
        return $this->frames;
    }

    /**
     * The live top of this stack when a live frame covered it in the earlier stack and this change removed that frame,
     * so it comes back on top; none for ready, a new frame, a top that did not change, or a top only finished or
     * switched-off frames covered, since it already answered first.
     */
    public function topResumedSince(self $previous): Frame|null
    {
        $top = $this->top();
        $previousTop = $previous->top();
        $coverRemoved = ! in_array($previousTop->id, $this->frameIds(), true);
        $wasHeld = in_array($top->id, $previous->frameIds(), true);

        if ($this->hasNoUncoveredWork($top, $wasHeld, $previousTop, $coverRemoved)) {
            return null;
        }

        return $top;
    }

    /**
     * The highest live frame: the one a hook asks first and the only one that may push. Finished and switched-off
     * frames above it stay stored but are passed over.
     *
     * @throws MissingBottomState when the stack holds no live frame at all
     */
    public function top(): Frame
    {
        foreach (array_reverse($this->frames) as $frame) {
            if ($frame->isLive()) {
                return $frame;
            }
        }

        throw MissingBottomState::for('top');
    }

    /**
     * @return list<string>
     */
    public function frameIds(): array
    {
        return array_map(fn (Frame $frame) => $frame->id, $this->frames);
    }

    public function records(): FrameRecordList
    {
        return new FrameRecordList(array_map(fn (Frame $frame) => $frame->record(), $this->frames));
    }

    /**
     * @param  iterable<list<SelectedStateMethod>>  $selected
     * @param  Closure(Command<mixed>): ChildOperation  $declareChild
     */
    private function replyFrom(
        iterable $selected,
        HookInput $input,
        AgentTextRenderer $texts,
        Closure $declareChild,
        NativeHookObservation|null $observation = null,
    ): HookReply {
        $before = $this->snapshot();
        $steps = [];
        $context = [];
        $messages = [];
        $effects = [];
        $receipts = [];
        $optional = [];
        $stack = $this;
        $highest = null;

        foreach ($selected as $handlers) {
            $winner = null;
            $rewrite = null;

            foreach ($handlers as $handler) {
                $returned = $handler->replyHook($input, $observation);

                $replied = HookReplyOrigin::replying(
                    $returned,
                    $handler->receiver,
                    $input->methodName(),
                    $this->target,
                    $declareChild,
                );

                $decision = $replied->decision()->getOrCall(StateReplyDecision::delegate(...));
                $type = $decision->replyType();

                if (! $input->accepts($type)) {
                    throw InvalidHookReply::for($input->methodName(), $type->value);
                }

                $steps[] = $handler->walkStep($decision, count($replied->lines()), $texts);

                $effects = [
                    ...$effects,
                    ...$replied->effects(),
                ];

                foreach ($replied->pushes() as $push) {
                    $stack = $stack->withStateOnTop($push);
                }

                foreach ($replied->lines() as $line) {
                    $words = $texts->render($line->text);

                    if ($this->isOptionalContext($line)) {
                        $optional[] = $words;

                        continue;
                    }

                    $context[] = $words;

                    if ($this->isMessageLine($line)) {
                        $messages[] = $words;
                    }

                    if ($this->hasReceiptContext($line)) {
                        $receipts[] = new ContextReceipt($words, $line->receiptKey);
                    }
                }

                if ($type->endsFrameWalk()) {
                    $winner ??= $decision;
                }

                if ($type === ReplyType::Rewrite) {
                    $rewrite ??= $decision;
                }
            }

            if ($winner === null) {
                $highest ??= $rewrite;

                continue;
            }

            if ($winner->replyType() === ReplyType::Deny) {
                $highest = $winner;
            }

            break;
        }

        return new HookReply($highest ?? StateReplyDecision::allow(), $context, $steps, $stack, $messages, [
            ...$effects,
            ...$stack->lifecycleEffectsSince($before),
        ], $receipts, $optional);
    }

    /** @phpstan-assert-if-false !=null $bottom */
    private function hasNoLiveBottom(Frame|null $bottom = null): bool
    {
        return $bottom === null || ! $bottom->isBottom() || ! $bottom->isLive();
    }

    private function isActiveFrame(Frame $frame): bool
    {
        return $frame->isLive() && ! $frame->state instanceof PassiveState;
    }

    /** @phpstan-assert-if-true =TurnState $frame->state */
    private function isLiveTurnFrame(Frame $frame): bool
    {
        return $frame->state instanceof TurnState && $frame->isLive();
    }

    /** @phpstan-assert-if-true =AcknowledgesContextLine $frame->state */
    private function canAcknowledgeContext(Frame $frame): bool
    {
        return $frame->isLive() && $frame->state instanceof AcknowledgesContextLine;
    }

    private function isLiveHold(Frame $frame): bool
    {
        return $frame->isLive() && $frame->state instanceof WorkHold;
    }

    /** @phpstan-assert-if-true =\App\States\Contracts\Work\InstructingState $state */
    private function hasRequestedInstructions(bool $isRequested, AgentState $state): bool
    {
        return $isRequested && $state instanceof InstructingState;
    }

    /** @phpstan-assert-if-false !=null $lifted */
    private function canKeepCurrentTop(Frame|null $lifted = null): bool
    {
        return $lifted === null || $lifted->id === $this->top()->id;
    }

    private function shouldKeepFrame(Frame $held): bool
    {
        return $held->isBottom() || ! $held->isFinished();
    }

    private function survivesCleanup(Frame $frame): bool
    {
        return $frame->isBottom() || $frame->isLive();
    }

    private function hasNoUncoveredWork(
        Frame $top,
        bool $wasHeld,
        Frame $previousTop,
        bool $wasCoverRemoved,
    ): bool {
        return $top->isBottom() || ! $wasHeld || $previousTop->id === $top->id || ! $wasCoverRemoved;
    }

    /** @phpstan-assert-if-true =\App\States\Decisions\ContextLine $line */
    private function isOptionalContext(ContextLine|MessageLine $line): bool
    {
        return $line instanceof ContextLine && $line->isOptional;
    }

    /** @phpstan-assert-if-true MessageLine $line */
    private function isMessageLine(ContextLine|MessageLine $line): bool
    {
        return $line instanceof MessageLine;
    }

    /** @phpstan-assert-if-true =\App\States\Decisions\ContextLine $line */
    private function hasReceiptContext(ContextLine|MessageLine $line): bool
    {
        return $line instanceof ContextLine && $line->receiptKey !== null;
    }
}
