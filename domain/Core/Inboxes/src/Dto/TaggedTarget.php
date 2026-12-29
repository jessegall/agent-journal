<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;

/**
 * Where the words of a block go: the inbox and the message they answer there, which is none for words that answer none.
 */
final class TaggedTarget extends JournalDto
{
    /**
     * @param  Inbox  $inbox
     * @param  Option<Message>  $message
     */
    public function __construct(public readonly Inbox $inbox, public readonly Option $message) {}
}
