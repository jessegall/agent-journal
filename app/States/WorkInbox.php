<?php

declare(strict_types=1);

namespace App\States;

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

        $frames = array_reverse($this->restorer->restore($record->frames, $record->target)->frames());
        $states = array_map(fn (Frame $frame) => $frame->state, $frames);
        $inbox = array_find($states, fn (AgentState $state) => $state instanceof InboxWorkFrame);

        if ($inbox instanceof InboxWorkFrame) {
            return $inbox->inboxAddress();
        }

        return null;
    }
}
