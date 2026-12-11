<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Inboxes\InboxesStore;
use Domain\Inboxes\Models\Inbox;

/**
 * The request of a page about one inbox.
 */
final class InboxRequest extends RecordRequest
{
    /**
     * The inbox the address names; not found when it does not exist.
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
