<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Enums\ChatTabStatus;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat in the chat page's tabs: its inbox, its name, its address, how many of its messages the viewer has not read,
 * whether it waits for the viewer, how it stands, whether it is pinned, how recently the viewer opened it, and its
 * agent's mark.
 */
#[TypeScript]
final class ChatTabData extends JournalData implements Contextual
{
    /**
     * The key of the tab of a chat that is not started yet.
     */
    public const string NEW_CHAT = 'new';

    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $href
     * @param  Option<string>  $closeUrl  none for a chat that is not started yet
     * @param  Option<string>  $moveUrl  none for a chat that is not started yet
     * @param  int  $count  the messages the viewer has not read
     * @param  bool  $isWaiting  whether a card docked in the chat waits for the viewer
     * @param  Option<ChatTabStatus>  $displayStatus  how it stands; none without an agent or a waiting card
     * @param  bool  $isPinned  whether the viewer pinned the tab, so it stands first and stays
     * @param  int  $openedRank  0 for the chat the viewer opened last, 1 for the one before it, and so on
     * @param  Option<ChatAgentMarkData>  $agent  the chat's agent; none for a chat without one
     * @param  Option<MenuReferenceData>  $contextMenu  the chat's menu, which the tab opens on a right click
     * @param  Option<float>  $position  the tab's place within its group, when shown in the tab strip
     * @param  Option<string>  $lastWrittenAt  when something was last written in it; none where only open chats show
     * @param  bool|Optional  $isNaming  whether another name is being made for the chat
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $href,
        public readonly Option $closeUrl,
        public readonly Option $moveUrl,
        public readonly int $count,
        public readonly bool $isWaiting,
        public readonly Option $displayStatus,
        public readonly bool $isPinned,
        public readonly int $openedRank,
        public readonly Option $agent,
        public readonly Option $contextMenu,
        public readonly Option $position = new None(),
        public readonly Option $lastWrittenAt = new None(),
        public readonly bool|Optional $isNaming = new Optional(),
    ) {}

    /**
     * The same chat with when something was last written in it.
     */
    public function writtenAt(Carbon $time): self
    {
        return clone ($this, ['lastWrittenAt' => new Some($time->toIso8601String())]);
    }

    /**
     * The tab of a chat that is not started yet, which stands last.
     */
    public static function ofNewChat(): self
    {
        return self::from([
            'key' => self::NEW_CHAT,
            'label' => __('chat.unnamed'),
            'href' => route('chats.new'),
            'count' => 0,
            'openedRank' => 0,
        ]);
    }

    /**
     * The tab of an inbox's chat with its agent, read with its unread count; the open chat is read without one and shows
     * none, as its messages are read as they arrive.
     *
     * @param  InboxContract  $inbox
     * @param  Option<ChatAgentMarkData>  $agent
     * @param  bool  $isOpen
     * @param  bool  $isWaiting
     * @param  bool  $isPinned
     * @param  int  $openedRank
     * @param  Option<float>  $position
     * @return self
     */
    public static function ofInbox(
        InboxContract $inbox,
        Option $agent,
        bool $isOpen,
        bool $isWaiting,
        bool $isPinned,
        int $openedRank,
        Option $position = new None(),
    ): self {
        $unreadCount = $isOpen ? 0 : $inbox->unreadCount();
        $href = route('chats.show', $inbox->id);
        $closeUrl = route('chats.close', $inbox->id);
        $moveUrl = route('chats.move', $inbox->id);
        $contextMenu = Option::fromValue(MenuReferenceData::to(ChatMenu::class, $inbox->id));

        return new self(
            $inbox->id,
            $inbox->label,
            $href,
            new Some($closeUrl),
            new Some($moveUrl),
            $unreadCount,
            $isWaiting,
            ChatTabStatus::ofChat($isWaiting, $agent),
            $isPinned,
            $openedRank,
            $agent,
            $contextMenu,
            $position,
            isNaming: $inbox->isNaming(),
        );
    }
}
