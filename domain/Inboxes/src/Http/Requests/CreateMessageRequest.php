<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\InboxesStore;
use Domain\Inboxes\Models\Inbox;

/**
 * The request that writes a message to the inbox the address names.
 */
final class CreateMessageRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:20000'],
        ];
    }

    /**
     * The message the request writes.
     */
    public function message(): CreateMessageData
    {
        return CreateMessageData::from($this->validated());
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
