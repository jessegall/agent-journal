<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Controllers\OpenChildCardController;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Http\Requests\RecordRequest;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatChangeCursor;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Chat\Http\Requests\Concerns\ChecksChatInput;
use Domain\Chat\Http\Requests\Concerns\ReadsOpenedKeys;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;
use Inertia\Support\Header;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page about one chat, the chat of the inbox the address names.
 */
#[Scoped]
class ChatRequest extends RecordRequest implements ConversationChat
{
    use ParsesOptionalInput;
    use ReadsOpenedKeys;

    /**
     * The header in which a page sends how far it holds the newest entries of the chat.
     */
    public const string CHANGE_CURSOR_HEADER = 'Journal-Chat-Change-Cursor';

    private const string FIND_FIELD = 'find';

    private const string AFTER_FIELD = 'after';

    private const string BEFORE_FIELD = 'before';

    private const string CARD_FIELD = OpenChildCardController::CARD;

    /**
     * The inbox the address names, read once for the request.
     *
     * @var Option<InboxContract>
     */
    private Option $inbox;

    /**
     * The inbox the chat is; not found when it does not exist.
     */
    #[Override]
    public function record(): InboxContract
    {
        return $this->inbox()->getOrThrow(new NotFoundHttpException());
    }

    /**
     * Whether the viewer is in the chat, rather than reading along.
     */
    public function isViewerMember(): bool
    {
        return in_array($this->user()->actorId(), $this->record()->memberActorIds(), true);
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
     * Whether the browser visits the page, rather than reading a part of the one it shows.
     */
    #[Override]
    public function isOpening(): bool
    {
        return ! $this->hasHeader(Header::PARTIAL_ONLY);
    }

    /**
     * The page of entries the address names; none for the one the chat opens with.
     *
     * @return Option<ChatEntryCursor>
     */
    #[Override]
    public function entryCursor(): Option
    {
        return $this->optionalString(ChatEntryListData::PAGE_NAME)->map(ChatEntryCursor::fromText(...));
    }

    /**
     * How far the page holds the newest entries of the chat; none when it holds none or sent no whole cursor.
     *
     * @return Option<ChatChangeCursor>
     */
    #[Override]
    public function changeCursor(): Option
    {
        return $this->changeCursorOf($this->recordId());
    }

    /**
     * How far the page holds the newest entries of the chat of the inbox, as changeCursor gives it for the address.
     *
     * @return Option<ChatChangeCursor>
     */
    public function changeCursorOf(string $inboxId): Option
    {
        $texts = (string) $this->headers->get(self::CHANGE_CURSOR_HEADER);

        return ChatChangeCursor::ofChatIn($texts, $inboxId);
    }

    /**
     * The words the list of chats searches for; none while nothing was typed.
     *
     * @return Option<string>
     */
    public function findWords(): Option
    {
        return $this->optionalString(self::FIND_FIELD);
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
     * The key of the floating card the chat opens with, from the page's own header or else the address; none when neither
     * names one.
     *
     * @return Option<string>
     */
    public function cardKey(): Option
    {
        return Option::fromValue($this->header(OpenChildCardController::CARD_HEADER))
            ->orElse($this->optionalString(self::CARD_FIELD));
    }

    /**
     * A cursor that is not whole is refused.
     */
    #[Override]
    public function rules(): array
    {
        if (! $this->checksChatInput()) {
            return [];
        }

        return [
            ChatEntryListData::PAGE_NAME => ['nullable', 'regex:'.ChatEntryCursor::PATTERN],
            self::CARD_FIELD => ['nullable', 'string', 'max:40'],
            self::FIND_FIELD => ['nullable', 'string', 'max:120'],
            self::AFTER_FIELD => ['nullable', 'ulid'],
            self::BEFORE_FIELD => ['nullable', 'ulid'],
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
        $inbox = Option::fromValue($this->route($this->routeParameter()));

        if ($this->checksChatInput() && $inbox->isDefined()) {
            $this->record();
        }
    }

    /**
     * Whether the endpoint validates chat input as part of opening the chat.
     */
    private function checksChatInput(): bool
    {
        return $this instanceof ChecksChatInput || static::class === self::class;
    }

    /**
     * The inbox the address names with its members; none when it does not exist or the viewer may not see it.
     *
     * @return Option<InboxContract>
     */
    private function inbox(): Option
    {
        return $this->inbox ??= $this->makeApi(ChatPolicy::class)->visibleInbox($this->recordId());
    }

    /**
     * The record the chat is, whose changes alone reload what its page shows of it.
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Inbox::class, $this->recordId());
    }

    /**
     * The subject of the turns about the chat, by which what its agents did is read.
     */
    #[Override]
    public function runSubject(): string
    {
        return InboxSubject::of($this->recordId());
    }

    /**
     * The message the chat is opened at; none when the address names none.
     *
     * @return Option<string>
     */
    #[Override]
    public function openedMessageId(): Option
    {
        return $this->optionalString('message');
    }
}
