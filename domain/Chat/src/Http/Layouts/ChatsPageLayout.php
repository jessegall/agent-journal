<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ListQuery;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Chat\Data\ChatListItemData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The inboxes the current actor is in, drawn as chats, newest first: the list every chat page shows.
 *
 * @extends ListPageLayout<Inbox>
 */
abstract class ChatsPageLayout extends ListPageLayout
{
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

    final protected function query(): ListQuery
    {
        $records = $this->inboxes->paginator($this->current->actor(), self::PAGE_SIZE, $this->searchWords());

        return new ListQuery($records);
    }

    /**
     * Draws an inbox as a chat list item with its label and how many of its messages the viewer has not read.
     *
     * @param  Inbox  $record
     * @return ChatListItemData
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('chats.show', $record->id);
        $count = Option::fromValue($record->unread_count, 0);

        return new ChatListItemData($record->id, $record->label, $href, $count);
    }

    /**
     * The chat's own list item, with its unread count and a chevron.
     *
     * @return Option<PageComponentData>
     */
    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/ChatItem');
    }

    /**
     * The notice shown when there are no chats.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Speech,
            'title' => 'No chats yet',
            'text' => 'A chat is a conversation with an agent.',
        ]);
    }

    final protected function listHref(): string
    {
        return route('chats.index');
    }

    /**
     * Starting a new chat, on its own page.
     */
    final protected function actions(): PageActionSetData
    {
        $href = route('chats.new');
        $create = PageActionData::visit('New chat', $href);

        return PageActionSetData::withPrimary($create);
    }
}
