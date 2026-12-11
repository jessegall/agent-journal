<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Core\Inboxes\Models\Inbox;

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
        return Inbox::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the inbox's id.
     */
    protected function routeParameter(): string
    {
        return 'inbox';
    }
}
