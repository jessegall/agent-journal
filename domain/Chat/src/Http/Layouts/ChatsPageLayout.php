<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\FinishedPage;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Data\ChatListItemData;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The inboxes the current actor is in, drawn as chats, newest first: the list every chat page shows.
 *
 * @extends ListPageLayout<InboxContract>
 */
abstract class ChatsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(Inboxes::class)]
    public Inboxes $inboxes;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * The title of the chats list.
     */
    #[Override]
    final public function title(): string
    {
        return __('chat.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        $actor = $this->current->actor();
        $filters = InboxFilters::forActor($actor)->labelContains($this->searchWords())->withUnreadCount($actor);

        return new FinishedPage($this->inboxes->paginate(self::PAGE_SIZE, $filters));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function resultReloadSignals(): array
    {
        return [InboxEvent::class, MessageEvent::class];
    }

    /**
     * Draws an inbox as a chat list item with its label and how many of its messages the viewer has not read.
     *
     * @param  InboxContract  $record
     * @return ChatListItemData
     */
    #[Override]
    final protected function itemOf(object $record): ListPageItemData
    {
        $href = route('chats.show', $record->id);

        $item = ChatListItemData::from([
            'key' => $record->id,
            'label' => $record->label,
            'count' => $record->unreadCount(),
            'href' => $href,
        ]);

        return $item->withContextMenu(RecordMenu::referenceTo(RecordReference::to(Inbox::class, $record->id)));
    }

    /**
     * The chat's own list item, with its unread count and a chevron.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/ChatItem');
    }

    /**
     * The notice shown when there are no chats.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Speech,
            'title' => __('chat.empty_notice.title'),
            'text' => __('chat.empty_notice.text'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('chats.index');
    }

    /**
     * Starting a new chat, on its own page.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $href = route('chats.new');
        $create = PageActionData::visit(__('chat.actions.label'), $href);

        return PageActionSetData::withPrimary($create);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isSearchable(): bool
    {
        return true;
    }

    /**
     * What the card for the primary action says it does.
     */
    #[Override]
    final protected function wayLine(): string
    {
        return __('chat.landing.way_line');
    }
}
