<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\TabRequest;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Data\FloatingDockItemsPropsData;
use Domain\Chat\Data\OpenChatsPropsData;
use Domain\Chat\Entries\ChatChangeCursor;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Chat\Models\DockItem;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a browser tab for the chats that stand open over every page.
 */
#[Scoped]
final class ChatWindowsRequest extends TabRequest
{
    /**
     * The field with the words typed in the list, apart from the words a page of its own searches for.
     */
    private const string FIND_FIELD = 'findChat';

    /**
     * The field with the message a window shows, which may stand far back.
     */
    private const string MESSAGE_FIELD = 'message';

    /**
     * The ids of the chats whose title bar or minimised tab is requested, as many as a tab keeps open.
     *
     * @return list<string>
     */
    public function chatIds(): array
    {
        return array_slice(array_keys($this->requestedWithin(OpenChatsPropsData::CHATS)), 0, OpenChatsPropsData::LIMIT);
    }

    /**
     * The values requested of each conversation, by the id of its chat; an empty list for a whole conversation.
     *
     * @return array<string, list<string>>
     */
    public function conversationValues(): array
    {
        $requested = $this->requestedWithin(OpenChatsPropsData::CONVERSATIONS);

        return array_slice($requested, 0, OpenChatsPropsData::CONVERSATION_LIMIT, true);
    }

    /**
     * The ids of the docked items the tab shows as windows, as many as a dock holds open.
     *
     * @return list<string>
     */
    public function floatingItemIds(): array
    {
        $itemIds = array_keys($this->requestedWithin(FloatingDockItemsPropsData::ITEMS));

        return array_slice($itemIds, 0, DockItem::OPEN_CARD_LIMIT);
    }

    /**
     * The words typed in the list of chats; none while nothing was typed.
     *
     * @return Option<string>
     */
    public function findWords(): Option
    {
        return $this->optionalString(self::FIND_FIELD);
    }

    /**
     * The page of entries requested, as the reader scrolls one conversation at a time.
     *
     * @return Option<ChatEntryCursor>
     */
    public function entryCursor(): Option
    {
        return $this->optionalString(ChatEntryListData::PAGE_NAME)->map(ChatEntryCursor::fromText(...));
    }

    /**
     * The message a window shows; none while it shows the newest ones.
     *
     * @return Option<string>
     */
    public function openedMessageId(): Option
    {
        return $this->optionalString(self::MESSAGE_FIELD);
    }

    /**
     * How far the tab holds the newest entries of the chat.
     *
     * @param  string  $chatId
     * @return Option<ChatChangeCursor>
     */
    public function changeCursorOf(string $chatId): Option
    {
        return ChatChangeCursor::ofChatIn((string) $this->header(ChatRequest::CHANGE_CURSOR_HEADER), $chatId);
    }

    /**
     * A cursor that is not whole is refused.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ChatEntryListData::PAGE_NAME => ['nullable', 'regex:'.ChatEntryCursor::PATTERN],
            self::FIND_FIELD => ['nullable', 'string', 'max:120'],
            self::MESSAGE_FIELD => ['nullable', 'string', 'max:40'],
        ];
    }
}
