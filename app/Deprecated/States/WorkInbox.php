<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use App\Deprecated\States\Contracts\InboxWorkFrame;
use App\Deprecated\States\Data\FactAddress;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\StackRestorer;
use App\Deprecated\States\AgentState;

/**
 * The inbox an agent works in now: the topmost inbox frame on its stack; none while no frame holds one.
 * Read at the moment work starts, so the work keeps it whatever the agent does later.
 *
 * @deprecated
 */
final readonly class WorkInbox
{
    use ResolvesTargetStacks;

    public function __construct(
        private StackRestorer $restorer,
    ) {}

    public function addressOf(StackTarget $target): FactAddress|null
    {
        $found = $this->authorizedStackOf($target);

        if ($found->isEmpty()) {
            return null;
        }

        $record = $found->get();

        return $this->inboxAddressIn($record);
    }

    private function inboxAddressIn(AgentStackRecord $record): FactAddress|null
    {
        $stack = $this->restorer->restore($record->frames, $record->target);
        $frames = array_reverse($stack->frames());
        $states = array_map(fn (Frame $frame) => $frame->state, $frames);
        $inbox = array_find($states, fn (AgentState $state) => $state instanceof InboxWorkFrame);

        if ($this->isInboxWorkFrame($inbox)) {
            return $inbox->inboxAddress();
        }

        return null;
    }

    /** @phpstan-assert-if-true InboxWorkFrame $inbox */
    private function isInboxWorkFrame(mixed $inbox): bool
    {
        return $inbox instanceof InboxWorkFrame;
    }
}
