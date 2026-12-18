<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Http\Requests\RecordRequest;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page about one chat, the chat of the inbox the address names.
 */
final class ChatRequest extends RecordRequest
{
    use ParsesOptionalInput;

    /**
     * The messages field.
     */
    private const string MESSAGES_FIELD = 'messages';

    /**
     * The after field.
     */
    private const string AFTER_FIELD = 'after';

    /**
     * The before field.
     */
    private const string BEFORE_FIELD = 'before';

    /**
     * The inbox the address names, read once for the request.
     *
     * @var Option<InboxResource>|null
     */
    private Option|null $inbox = null;

    /**
     * The first message of the chat the viewer has not read, read once for the request.
     *
     * @var Option<MessageResource>|null
     */
    private Option|null $firstUnreadMessage = null;

    /**
     * The inbox the chat is; not found when it does not exist.
     */
    #[Override]
    public function record(): InboxResource
    {
        return $this->inbox()->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The first message of the chat the viewer has not read; none when they read them all.
     *
     * @return Option<MessageResource>
     */
    public function firstUnreadMessage(): Option
    {
        $viewer = $this->container->make(CurrentActor::class)->actor();
        $inboxId = $this->record()->id;

        return $this->firstUnreadMessage ??= $this->makeApi(InboxesApi::class)->firstUnreadMessageOf($inboxId, $viewer);
    }

    /**
     * The name of the route the chat's page was opened at.
     */
    public function routeName(): string
    {
        $route = $this->route();

        return (string) $route?->getName();
    }

    /**
     * The page of entries the address names; none for the one the chat opens with.
     *
     * @return Option<ChatEntryCursor>
     */
    public function entryCursor(): Option
    {
        return $this->optionalString(ChatEntryListData::PAGE_NAME)->map(ChatEntryCursor::fromText(...));
    }

    /**
     * The ids of the messages the viewer was shown; none when the chat was only opened.
     *
     * @return list<string>
     */
    public function shownMessageIds(): array
    {
        return array_values($this->validated(self::MESSAGES_FIELD, []));
    }

    /**
     * The chat whose tab comes before a moved tab; none for the first place.
     *
     * @return Option<string>
     */
    public function afterInboxId(): Option
    {
        return $this->optionalString(self::AFTER_FIELD);
    }

    /**
     * The chat whose tab comes after a moved tab; none for the last place.
     *
     * @return Option<string>
     */
    public function beforeInboxId(): Option
    {
        return $this->optionalString(self::BEFORE_FIELD);
    }

    /**
     * A cursor that is not whole is refused, and so is a list of messages that holds anything but ids.
     */
    #[Override]
    public function rules(): array
    {
        return [
            ChatEntryListData::PAGE_NAME => [
                'nullable',
                'regex:'.ChatEntryCursor::PATTERN,
            ],
            self::MESSAGES_FIELD => [
                'nullable',
                'array',
            ],
            self::MESSAGES_FIELD.'.*' => [
                'string',
            ],
            self::AFTER_FIELD => [
                'nullable',
                'ulid',
            ],
            self::BEFORE_FIELD => [
                'nullable',
                'ulid',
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
     * Refuses a chat that does not exist as not found, before any read of the page or action on it.
     */
    #[Override]
    protected function prepareForValidation(): void
    {
        $this->record();
    }

    /**
     * The inbox the address names; none when it does not exist.
     *
     * @return Option<InboxResource>
     */
    private function inbox(): Option
    {
        return $this->inbox ??= $this->makeApi(InboxesApi::class)->find($this->recordId());
    }

    /**
     * The subject of the turns about the chat, by which what its agents did is read.
     */
    public function runSubject(): string
    {
        return InboxSubject::of($this->recordId());
    }
}
