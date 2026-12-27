<?php

declare(strict_types=1);

namespace Domain\Chat\Concerns;

use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Contracts\CurrentInbox;

/**
 * A job that docks a new record in the chat of the user the actor who created it works for.
 */
trait DocksNewRecord
{
    /**
     * Docks the record; nothing for an actor whose work no user sees.
     */
    public function handle(ChatApi $chat, CurrentInbox $currentInbox): void
    {
        foreach ($currentInbox->shownId() as $inboxId) {
            $chat->dockRecord($inboxId, $this->record());
        }
    }

    /**
     * The new record.
     */
    abstract protected function record(): RecordReference;
}
