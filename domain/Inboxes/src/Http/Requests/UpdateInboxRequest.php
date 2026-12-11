<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Inboxes\Data\UpdateInboxData;
use Domain\Inboxes\InboxesStore;
use Domain\Inboxes\Models\Inbox;

/**
 * The request that renames an inbox.
 */
final class UpdateInboxRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * The change the request asks for.
     */
    public function update(): UpdateInboxData
    {
        return UpdateInboxData::from($this->validated());
    }

    /**
     * The inbox the address names; not found when it does not exist.
     */
    public function record(): Inbox
    {
        return $this->store(InboxesStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the inbox's id.
     */
    protected function routeParameter(): string
    {
        return 'inbox';
    }
}
