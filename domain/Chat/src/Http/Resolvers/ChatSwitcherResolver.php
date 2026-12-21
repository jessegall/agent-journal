<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Paginated;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatChoiceGroupData;
use Domain\Chat\Data\ChatSwitcherData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\ChatAgentMarkReader;
use Domain\Chat\Support\ChatPreferences;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads the list of chats that opens from the open chat's tab, when it opens or when the viewer types in it.
 *
 * @implements PageResolver<ChatSwitcherData>
 */
final readonly class ChatSwitcherResolver implements PageResolver
{
    /**
     * The most recent chats it lists beside the open ones.
     */
    private const int RECENT_LIMIT = 4;

    /**
     * The most chats a search lists.
     */
    private const int FOUND_LIMIT = 12;

    public function __construct(
        private ChatRequest $request,
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private ChatAgentMarkReader $agentMarks,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatSwitcherData
    {
        $actor = $this->current->actor();
        $everyChat = self::withFacts(InboxFilters::forActor($actor)->matching(ArchiveFilter::Active), $actor);
        $opened = $this->inboxes->findMany(self::withFacts(InboxFilters::shownTo($actor), $actor))->values();

        return ChatSwitcherData::from([
            'groups' => $this->groupsOf($opened, $everyChat),
            'previousKey' => $opened->first(self::isNotOpenChat(?, $this->request->recordId()))?->id,
            'chatCount' => $this->inboxes->findMany($everyChat, new Paginated(1))->total(),
            'newChatHref' => route('chats.new'),
            'listHref' => route('chats.index'),
        ]);
    }

    /**
     * Whether the inbox is another chat than the open one.
     */
    private static function isNotOpenChat(InboxContract $inbox, string $openId): bool
    {
        return $inbox->id !== $openId;
    }

    /**
     * The groups the list shows: the chats that hold the words typed, or the usual groups when none were typed.
     *
     * @param  Collection<int, InboxContract>  $opened
     * @param  InboxFilters  $everyChat
     * @return list<ChatChoiceGroupData>
     */
    private function groupsOf(Collection $opened, InboxFilters $everyChat): array
    {
        $found = $this->request->findWords()->map($this->foundGroups($everyChat, ?));

        return $found->getOrCall(fn (): array => $this->defaultGroups($opened, $everyChat));
    }

    /**
     * The chats whose name holds the words, in one group.
     *
     * @param  InboxFilters  $everyChat
     * @param  string  $words
     * @return list<ChatChoiceGroupData>
     */
    private function foundGroups(InboxFilters $everyChat, string $words): array
    {
        $found = $this->inboxes->findMany($everyChat->labelContains($words)->limit(self::FOUND_LIMIT))->values();

        return [ChatChoiceGroupData::ofChats(__('chat.choices.found'), $this->choicesOf($found))];
    }

    /**
     * The chats that need the viewer, the open ones and the recent ones, each in a group of its own that has any.
     *
     * @param  Collection<int, InboxContract>  $opened
     * @param  InboxFilters  $everyChat
     * @return list<ChatChoiceGroupData>
     */
    private function defaultGroups(Collection $opened, InboxFilters $everyChat): array
    {
        $openedIds = self::idsOf($opened);

        $recent = $this->inboxes->findMany(
            $everyChat->except($openedIds, $this->request->recordId())->limit(self::RECENT_LIMIT),
        )->values();

        $choices = $this->choicesOf($opened->concat($recent)->values());

        $waitingItems = array_filter($choices, static fn (ChatTabData $choice): bool => $choice->isWaiting);
        $openItems = array_filter($choices, self::isOpenAndQuiet(?, $openedIds));
        $othersItems = array_filter($choices, self::isRecentAndQuiet(?, $openedIds));

        $groups = [
            ChatChoiceGroupData::ofChats(__('chat.choices.needs_you'), $waitingItems),
            ChatChoiceGroupData::ofChats(__('chat.choices.open'), $openItems),
            ChatChoiceGroupData::ofChats(__('chat.choices.recent'), $othersItems),
        ];

        return array_values(
            array_filter($groups, static fn (ChatChoiceGroupData $group): bool => $group->items !== []),
        );
    }

    /**
     * The ids of the inboxes, in their order.
     *
     * @param  Collection<int, InboxContract>  $inboxes
     * @return list<string>
     */
    private static function idsOf(Collection $inboxes): array
    {
        return $inboxes->map(static fn (InboxContract $inbox): string => $inbox->id)->values()->all();
    }

    /**
     * Whether the chat is open and needs nothing from the viewer.
     *
     * @param  ChatTabData  $choice
     * @param  list<string>  $openedIds
     * @return bool
     */
    private static function isOpenAndQuiet(ChatTabData $choice, array $openedIds): bool
    {
        return ! $choice->isWaiting && in_array($choice->key, $openedIds, true);
    }

    /**
     * Whether the chat is not open and needs nothing from the viewer.
     *
     * @param  ChatTabData  $choice
     * @param  list<string>  $openedIds
     * @return bool
     */
    private static function isRecentAndQuiet(ChatTabData $choice, array $openedIds): bool
    {
        return ! $choice->isWaiting && ! in_array($choice->key, $openedIds, true);
    }

    /**
     * The choices of the chats, each with its agent and whether a card in it waits for the viewer.
     *
     * @param  Collection<int, InboxContract>  $inboxes
     * @return list<ChatTabData>
     */
    private function choicesOf(Collection $inboxes): array
    {
        $marks = $this->agentMarks->marksOf($inboxes);
        $inboxIds = self::idsOf($inboxes);
        $waitingIds = DockItem::query()->waitingInAny($inboxIds)->pluck('inbox_id')->all();
        $preferences = ChatPreferences::ofChats($this->current->actor(), $inboxIds);
        $choices = [];

        foreach ($inboxes as $inbox) {
            $agent = Option::fromArraysValue($marks, $inbox->id);

            $isWaiting = in_array($inbox->id, $waitingIds, true);
            $isPinned = $preferences->get($inbox->id)?->isPinned() ?? false;

            $choices[] = ChatTabData::ofInbox($inbox, $agent, false, $isWaiting, $isPinned, 0);
        }

        return $choices;
    }

    /**
     * The filters with what a choice shows of a chat: its members and how much the actor has not read.
     */
    private static function withFacts(InboxFilters $filters, Actor $actor): InboxFilters
    {
        return $filters->withMembers()->withUnreadCount($actor);
    }
}
