<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use Domain\Core\Inboxes\Contracts\MessageHeader;

/**
 * The page that shows a message at its place, given by the part of the journal that has one.
 */
interface MessageAddress
{
    /**
     * The address that opens the message.
     */
    public function addressOf(MessageHeader $message): string;
}
