<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Http\Requests\RecordRequest;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Override;
use PhpOption\Option;

/**
 * The request of a page about one chat, the chat of the inbox the address names.
 */
final class ChatRequest extends RecordRequest
{
    use ParsesOptionalInput;

    /**
     * The inbox the chat is; not found when it does not exist.
     */
    #[Override]
    public function record(): Inbox
    {
        return $this->makeApi(InboxesApi::class)->findOrFail($this->recordId());
    }

    /**
     * The page of entries the address asks for; none for the one the chat opens with.
     *
     * @return Option<ChatEntryCursor>
     */
    public function entryCursor(): Option
    {
        return $this->optionalString(ChatEntryListData::PAGE_NAME)->map(ChatEntryCursor::fromText(...));
    }

    /**
     * A cursor that is not whole is refused.
     */
    #[Override]
    public function rules(): array
    {
        return [
            ChatEntryListData::PAGE_NAME => [
                'nullable',
                'regex:'.ChatEntryCursor::PATTERN,
            ],
        ];
    }

    /**
     * The route value that holds the inbox's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'inbox';
    }

    /**
     * The subject of the turns about the chat, by which what its agents did is read.
     */
    public function runSubject(): string
    {
        return InboxSubject::of($this->recordId());
    }
}
