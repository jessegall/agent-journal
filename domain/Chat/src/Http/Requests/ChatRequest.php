<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * The request of a page about one chat, the chat of the inbox the address names.
 */
final class ChatRequest extends RecordRequest
{
    /**
     * The inbox the chat is; not found when it does not exist.
     */
    public function record(): Inbox
    {
        return $this->makeStore(InboxesStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the inbox's id.
     */
    protected function routeParameter(): string
    {
        return 'inbox';
    }
}
