<?php

declare(strict_types=1);

namespace Domain\Chat\Concerns;

use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Contracts\CurrentInbox;

/**
 * A job that docks a new record in the chat the actor who created it works in.
 */
trait DocksNewRecord
{
    /**
     * Docks the record; nothing for an actor that works in no chat.
     */
    public function handle(ChatApi $chat, CurrentInbox $currentInbox): void
    {
        foreach ($currentInbox->id() as $inboxId) {
            $chat->dock($inboxId, $this->record());
        }
    }

    /**
     * The new record.
     */
    abstract protected function record(): RecordReference;
}
