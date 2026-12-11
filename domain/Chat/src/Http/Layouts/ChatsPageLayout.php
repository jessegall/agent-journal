<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\CreationFormData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Chat\ChatStore;
use Domain\Inboxes\InboxesStore;
use Domain\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The inboxes the current actor is in, drawn as chats, newest first: the list every chat page shows.
 *
 * @extends ListPageLayout<Inbox>
 */
abstract class ChatsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(ChatStore::class)]
    public ChatStore $chats;

    #[Hidden, FromContainer(InboxesStore::class)]
    public InboxesStore $inboxes;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'chat/Index';
    }

    /**
     * The title of the chats list.
     */
    final protected function title(): string
    {
        return 'Chats';
    }

    final protected function query(): Builder
    {
        return $this->inboxes->listQuery($this->current->actor());
    }

    /**
     * Draws an inbox as a chat list item with its label.
     *
     * @param  Inbox  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('chats.show', $record->id);

        return new ListPageItemData($record->id, $record->label, null, $href, Icon::Speech);
    }

    /**
     * The notice shown when there are no chats.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Speech, 'No chats yet', 'A chat is an inbox drawn as a conversation.');
    }

    final protected function listHref(): string
    {
        return route('chats.index');
    }

    /**
     * Starting a new chat.
     */
    final protected function actions(): PageActionSetData
    {
        $create = PageActionData::dialog('New chat', ChatPageLayout::NEW_CHAT_DIALOG);

        return PageActionSetData::withOptions($create, []);
    }

    /**
     * The dialog of a new chat: its name and the agent it is with.
     *
     * @return list<CreationFormData>
     */
    final protected function creationForms(): array
    {
        return [ChatPageLayout::newChatForm($this->chats)];
    }
}
