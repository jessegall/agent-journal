<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\FinishedPage;
use App\Engine\Domains\Paginated;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Data\ChatAgentMarkData;
use Domain\Chat\Data\ChatListItemData;
use Domain\Chat\Enums\ChatSection;
use Domain\Chat\Events\ChatPreferenceEvent;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Chat\Support\ChatAgentMarkReader;
use Domain\Chat\Support\ChatPreferences;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The inboxes the current actor is in, drawn as chats, its favorites first and each list newest first: the list every
 * chat page shows.
 *
 * @extends ListPageLayout<InboxContract>
 */
abstract class ChatsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(InboxesApi::class)]
    public InboxesApi $inboxes;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(ChatAgentMarkReader::class)]
    public ChatAgentMarkReader $agentMarks;

    /**
     * The agents of the chats on the page, by the id of their inbox.
     *
     * @var array<string, ChatAgentMarkData>
     */
    private array $agents;

    /** @var array<string, bool> */
    private array $favorites;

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
        $favoriteIds = ChatPreferences::favoriteIds($actor);
        $inboxes = InboxFilters::visibleTo($actor)->prioritizingIds($favoriteIds);
        $filters = $this->narrowed($inboxes)->withMembers()->withUnreadCount($actor);

        $page = $this->inboxes->findMany($filters, new Paginated(self::PAGE_SIZE));

        $chats = new Collection($page->items());
        $inboxIds = $chats->pluck('id')->all();

        $this->agents = $this->agentMarks->marksOf($chats);
        $this->favorites = ChatPreferences::ofChats($actor, $inboxIds)->pluck('is_favorite', 'inbox_id')->all();

        return new FinishedPage($page);
    }

    /**
     * The filters with the chosen filter and the searched words of the list.
     */
    private function narrowed(InboxFilters $filters): InboxFilters
    {
        return $filters->matching($this->filterIn(ArchiveFilter::class))->labelContains($this->searchWords());
    }

    /**
     * The viewer's favorites, and the other chats.
     */
    #[Override]
    final protected function sections(int $total): array
    {
        $actor = $this->current->actor();
        $favoriteIds = ChatPreferences::favoriteIds($actor);
        $inboxes = InboxFilters::visibleTo($actor)->matchingIds($favoriteIds);
        $filters = $this->narrowed($inboxes);
        $favoriteCount = $this->inboxes->findMany($filters, new Paginated(1))->total();

        return [
            ListSectionData::of(ChatSection::Favorites, ChatSection::Favorites->label(), $favoriteCount),
            ListSectionData::ofRest(ChatSection::Others, ChatSection::Others->label(), $total - $favoriteCount),
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @param  InboxContract  $record
     * @return Option<ChatSection>
     */
    #[Override]
    final protected function sectionOf(object $record): Option
    {
        $isFavorite = $this->isFavorite($record);
        $section = $isFavorite ? ChatSection::Favorites : ChatSection::Others;

        return new Some($section);
    }

    /**
     * The active chats first, and those in the archive.
     *
     * @return Option<class-string<ArchiveFilter>>
     */
    #[Override]
    final protected function filterType(): Option
    {
        return new Some(ArchiveFilter::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function resultReloadSignals(): array
    {
        return [
            AgentEvent::class,
            DriverRunShownEvent::class,
            InboxEvent::class,
            MessageEvent::class,
            PresenceEvent::class,
            ChatPreferenceEvent::class,
        ];
    }

    /**
     * Draws an inbox as a chat list item with its label, its agent, how many of its messages the viewer has not read and
     * whether it is one of the viewer's favorites. A chat of others, which the owner of the journal reads along in, is
     * marked so and counts nothing unread.
     *
     * @param  InboxContract  $record
     * @return ChatListItemData
     */
    #[Override]
    final protected function itemOf(object $record): ListPageItemData
    {
        $href = route('chats.show', $record->id);
        $isFavorite = $this->isFavorite($record);
        $favoriteRoute = $isFavorite ? 'chats.unfavorite' : 'chats.favorite';
        $isTheirs = $this->isTheirs($record);
        $unreadCount = $isTheirs ? $record->unreadCount() : 0;
        $othersMark = __('chat.list.others_mark');

        $item = ChatListItemData::from([
            'key' => $record->id,
            'label' => $record->label,
            'count' => $unreadCount,
            'agent' => Option::fromArraysValue($this->agents, $record->id),
            'href' => $href,
            'isFavorite' => $isFavorite,
            'favoriteHref' => route($favoriteRoute, $record->id),
            'lineType' => Option::when(! $isTheirs, $othersMark),
        ]);

        return $item->withContextMenu(MenuReferenceData::to(ChatMenu::class, $record->id));
    }

    /**
     * Whether the viewer is a member of the chat, and does not see it only as the owner of the journal.
     */
    private function isTheirs(InboxContract $chat): bool
    {
        return in_array($this->current->actor()->actorId(), $chat->memberActorIds(), true);
    }

    /**
     * Whether the viewer has marked the chat as a favorite.
     */
    private function isFavorite(InboxContract $chat): bool
    {
        return $this->favorites[$chat->id] ?? false;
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
     * The notice shown when there are no chats, or none in the archive.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        if ($this->filterIn(ArchiveFilter::class)->is(ArchiveFilter::Archived)) {
            return PageNoticeData::from([
                'icon' => Icon::Speech,
                'title' => __('chat.archived_notice.title'),
                'text' => __('chat.archived_notice.text'),
            ]);
        }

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
