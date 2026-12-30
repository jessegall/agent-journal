<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Records\RecordReference;

/**
 * Writes in a chat what came of records agents wait for, such as the answer to a question. A domain that shows chats
 * fills it in.
 */
interface RecordReplyWriter
{
    /**
     * Writes the words once in the chat, where it shows one of the records, as the actor who acts now.
     *
     * @param  string  $inboxId
     * @param  list<RecordReference>  $records
     * @param  string  $body
     */
    public function writeReply(string $inboxId, array $records, string $body): void;
}
