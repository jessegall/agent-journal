<?php

declare(strict_types=1);

namespace App\Agents\States\EventDelivery;

use App\Drivers\Hooks\StateEvents\StateEventActivity;
use App\States\Declarations\StateMethod;
use App\States\Declarations\StateMethodRegistry;
use App\States\Engine\Enums\CommandOriginStatus;
use App\States\Frames\Frame;
use App\States\SelectedStateMethod;
use App\States\StateMethodSelector;

/**
 * Checks the same originating frame against the current authorized snapshot in the command transaction.
 *
 * @deprecated
 */
final readonly class StateEventOriginGuard
{
    public function __construct(
        private StateEventStackRestorer $stacks,
        private StateMethodSelector $selector,
        private StateEventActivity $activity,
        private StateMethodRegistry $methods,
    ) {}

    public function validate(StateEventOrigin $origin): CommandOriginStatus
    {
        return $this->activity->evaluate($origin->target, fn () => $this->validateFromSnapshot($origin));
    }

    private function validateFromSnapshot(StateEventOrigin $origin): CommandOriginStatus
    {
        $stack = $this->stacks->restoreActive($origin->dispatch, $origin->target);

        if ($stack->isEmpty()) {
            return CommandOriginStatus::TargetUnavailable;
        }

        $result = $origin->listenerResult;
        $frame = array_find($stack->get()->frames(), fn (Frame $frame) => $frame->id === $result->frameId());

        if ($this->hasChangedOrigin($frame, $result)) {
            return CommandOriginStatus::Stale;
        }

        if ($result->repliesAMoment()) {
            return CommandOriginStatus::Eligible;
        }

        if (! $frame->isEnabled()) {
            return CommandOriginStatus::Stale;
        }

        if ($result->isFromBehaviour()) {
            return CommandOriginStatus::Eligible;
        }

        if ($frame->isFinished()) {
            return $this->validateSettled($frame, $origin);
        }

        $selected = $this->selector->stateEvent($frame, $origin->dispatch->event);

        if ($selected->filter($result->matches(...))->isDefined()) {
            return CommandOriginStatus::Eligible;
        }

        return CommandOriginStatus::Stale;
    }

    private function validateSettled(Frame $frame, StateEventOrigin $origin): CommandOriginStatus
    {
        $retained = $this->methods->methodFor($frame->state::class, $origin->dispatch->event)
            ->map(fn (StateMethod $method) => new SelectedStateMethod($frame, $method, $frame->state, 0))
            ->filter($origin->listenerResult->matches(...));

        if ($retained->isDefined()) {
            return CommandOriginStatus::Eligible;
        }

        return CommandOriginStatus::Stale;
    }

    /** @phpstan-assert-if-false !=null $frame */
    private function hasChangedOrigin(
        Frame|null $frame,
        StateEventResult $result,
    ): bool {
        return $frame === null || ! $result->isFromFrame($frame);
    }
}
