<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Records\RecordReference;

/**
 * Writes in a chat what came of a record an agent waits for, such as the answer to its question. A domain that shows chats
 * fills it in.
 */
interface RecordReplyWriter
{
    /**
     * Writes the words once in the chat, where it shows the record, as the actor who acts now.
     */
    public function writeReply(string $inboxId, RecordReference $record, string $body): void;
}
