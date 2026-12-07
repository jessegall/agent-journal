<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\States\Contracts\InboxWorkFrame;
use App\States\Data\FactAddress;
use App\States\Data\StackTarget;
use App\States\Frames\Frame;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The inbox an agent works in now: the topmost inbox frame on its stack; none while no frame holds one.
 * Read at the moment work starts, so the work keeps it whatever the agent does later.
 */
final readonly class WorkInbox
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentStackRecordResolver $record,

        // ----------[ Dependencies ]----------

        private StackRestorer $restorer,

    ) {}

    public function addressOf(StackTarget $target): FactAddress|null
    {
        $found = $this->record->authorizedFor($target)->optional()->resolve();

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
