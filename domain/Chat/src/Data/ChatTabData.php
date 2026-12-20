<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat in the chat page's tabs: its inbox, its name, its address, how many of its messages the viewer has not read,
 * whether it waits for the viewer, how recently the viewer opened it, and its agent's mark and state.
 */
#[TypeScript]
final class ChatTabData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $href
     * @param  string  $closeUrl
     * @param  string  $moveUrl
     * @param  int  $count  the messages the viewer has not read
     * @param  bool  $isWaiting  whether a card docked in the chat waits for the viewer
     * @param  int  $openedRank  0 for the chat the viewer opened last, 1 for the one before it, and so on
     * @param  Option<ChatAgentMarkData>  $agent  the chat's agent; none for a chat without one
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $label,
        public readonly string $href,
        public readonly string $closeUrl,
        public readonly string $moveUrl,
        public readonly int $count,
        public readonly bool $isWaiting,
        public readonly int $openedRank,
        public readonly Option $agent,
    ) {}

    /**
     * The tab of an inbox's chat, read with its unread count, with its agent; the open chat's tab shows no unread count,
     * as its messages are read as they arrive.
     *
     * @param  InboxContract  $inbox
     * @param  Option<ChatAgentMarkData>  $agent
     * @param  bool  $isOpen
     * @param  bool  $isWaiting
     * @param  int  $openedRank
     * @return self
     */
    public static function ofInbox(
        InboxContract $inbox,
        Option $agent,
        bool $isOpen,
        bool $isWaiting,
        int $openedRank,
    ): self {
        $unreadCount = $isOpen ? 0 : $inbox->unreadCount();

        return new self(
            $inbox->id,
            $inbox->label,
            route('chats.show', $inbox->id),
            route('chats.close', $inbox->id),
            route('chats.move', $inbox->id),
            $unreadCount,
            $isWaiting,
            $openedRank,
            $agent,
        );
    }
}
