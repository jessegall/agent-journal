<?php

declare(strict_types=1);

namespace App\States\Contracts;

use App\States\Data\FactAddress;

/**
 * A frame of work in a conversation, such as reading an inbox or answering a message: what the agent does while it is
 * on the stack comes from that conversation, and a fact it causes is addressed to it.
 */
interface ConversationFrame
{
    /**
     * The agent in this frame's conversation, where what it does is addressed.
     */
    public function conversationAddress(): FactAddress;
}
