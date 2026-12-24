<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Paginated;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Data\ChatChoiceGroupData;
use Domain\Chat\Data\ChatSwitcherData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Models\ChatPreference;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Collection;

/**
 * Reads the chats a viewer chooses one from: the ones that need them, the open ones and a few recent ones, or the ones
 * whose name holds the words typed.
 */
final readonly class ChatChoiceReader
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
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private ChatAgentMarkReader $agentMarks,
    ) {}

    /**
     * The list the viewer chooses from.
     *
     * @param  Option<string>  $words  what the viewer typed; none while nothing was typed
     * @param  Option<string>  $openId  the chat the viewer is in; none on any other page
     * @return ChatSwitcherData
     */
    public function choices(Option $words = new None(), Option $openId = new None()): ChatSwitcherData
    {
        $actor = $this->current->actor();
        $everyChat = self::withFacts(InboxFilters::forActor($actor)->matching(ArchiveFilter::Active), $actor);
        $opened = $this->inboxes->findMany(self::withFacts(InboxFilters::shownTo($actor), $actor))->values();

        return ChatSwitcherData::from([
            'groups' => $this->groupsOf($opened, $everyChat, $words, $openId),
            'previousKey' => $opened->reject(self::isOpenChat(?, $openId))->first()?->id,
            'chatCount' => $this->inboxes->findMany($everyChat, new Paginated(1))->total(),
            'newChatHref' => route('chats.new'),
            'listHref' => route('chats.index'),
        ]);
    }

    /**
     * Whether the inbox is the chat the viewer is in.
     *
     * @param  InboxContract  $inbox
     * @param  Option<string>  $openId
     * @return bool
     */
    private static function isOpenChat(InboxContract $inbox, Option $openId = new None()): bool
    {
        return $openId->isSameAs(new Some($inbox->id));
    }

    /**
     * The groups the list shows: the chats that hold the words typed, or the usual groups when none were typed.
     *
     * @param  Collection<int, InboxContract>  $opened
     * @param  InboxFilters  $everyChat
     * @param  Option<string>  $words
     * @param  Option<string>  $openId
     * @return list<ChatChoiceGroupData>
     */
    private function groupsOf(
        Collection $opened,
        InboxFilters $everyChat,
        Option $words = new None(),
        Option $openId = new None(),
    ): array {
        $found = $words->map($this->foundGroups($everyChat, ?));

        return $found->getOrCall(fn (): array => $this->defaultGroups($opened, $everyChat, $openId));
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
     * @param  Option<string>  $openId
     * @return list<ChatChoiceGroupData>
     */
    private function defaultGroups(Collection $opened, InboxFilters $everyChat, Option $openId = new None()): array
    {
        $openedIds = self::idsOf($opened);

        $recent = $this->inboxes->findMany(
            $everyChat->except([...$openedIds, ...$openId])->limit(self::RECENT_LIMIT),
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
            $isPinned = Option::fromValue($preferences->get($inbox->id))->filter(self::isPinned(...))->isDefined();

            $choices[] = ChatTabData::ofInbox($inbox, $agent, false, $isWaiting, $isPinned, 0);
        }

        return $choices;
    }

    /**
     * Whether the viewer pinned the tab of the chat.
     */
    private static function isPinned(ChatPreference $preference): bool
    {
        return $preference->isPinned();
    }

    /**
     * The filters with what a choice shows of a chat: its members and how much the actor has not read.
     */
    private static function withFacts(InboxFilters $filters, Actor $actor): InboxFilters
    {
        return $filters->withMembers()->withUnreadCount($actor);
    }
}
