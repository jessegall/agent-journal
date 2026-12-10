<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Inboxes\InboxesStore;
use Domain\Inboxes\Models\Inbox;

/**
 * The request of a page about one chat, the chat of the inbox the address names.
 */
final class ChatRequest extends RecordRequest
{
    protected const string PARAMETER = 'inbox';

    /**
     * The inbox the chat is; not found when it does not exist.
     */
    public function record(): Inbox
    {
        return $this->store(InboxesStore::class)->findOrFail($this->recordId());
    }
}
