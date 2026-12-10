<?php

declare(strict_types=1);

namespace App\States\Contracts;

use App\States\Data\FactAddress;

/**
 * A frame of work in a inbox, such as reading an inbox or answering a message: what the agent does while it is
 * on the stack comes from that inbox, and a fact it causes is addressed to it.
 *
 * @deprecated
 */
interface InboxWorkFrame
{
    /**
     * The agent in this frame's inbox, where what it does is addressed.
     */
    public function inboxAddress(): FactAddress;
}
