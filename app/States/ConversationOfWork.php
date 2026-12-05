<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Models\AgentStackRecord;
use App\States\Contracts\ConversationFrame;
use App\States\Data\FactAddress;
use App\States\Data\StackTarget;
use App\States\Frames\Frame;

/**
 * The conversation an agent works in now: the topmost conversation frame on its stack; none while no frame holds one.
 * Read at the moment work starts, so the work keeps it whatever the agent does later.
 */
final readonly class ConversationOfWork
{
    public function __construct(private StackRestorer $restorer) {}

    public function addressOf(StackTarget $target): FactAddress|null
    {
        $record = AgentStackRecord::query()->authorizedFor($target)->first();

        if ($record === null) {
            return null;
        }

        $frames = array_reverse($this->restorer->restore($record->frames, $record->target)->frames());
        $states = array_map(fn (Frame $frame) => $frame->state, $frames);
        $conversation = array_find($states, fn (AgentState $state) => $state instanceof ConversationFrame);

        if ($conversation instanceof ConversationFrame) {
            return $conversation->conversationAddress();
        }

        return null;
    }
}
