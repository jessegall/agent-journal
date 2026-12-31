<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Dto\RecordNotice;

/**
 * Writes in a chat what came of records agents wait for, such as the answer to a question. A domain that shows chats
 * fills it in.
 */
interface RecordReplyWriter
{
    /**
     * Writes the lines of the records the chat shows unanswered as one message, as the actor who acts now.
     *
     * @param  string  $inboxId
     * @param  list<RecordNotice>  $notices
     * @return list<RecordReference> the records the chat shows nowhere
     */
    public function writeReply(string $inboxId, array $notices): array;
}
