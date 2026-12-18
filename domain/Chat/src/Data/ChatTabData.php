<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Resources\InboxResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat in the chat page's tabs: its inbox, its name, its address, how many of its messages the viewer has not read,
 * and its agent's mark and state.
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
     * @param  Option<int>  $count  the messages the viewer has not read; none when every one is read
     * @param  Option<DriverMarkData>  $mark  the driver's mark of the chat's agent; none for a chat without one
     * @param  bool  $isWorking
     * @param  bool  $isOnline  whether the chat's agent is online, working or not
     * @param  bool  $isLocal  whether the chat's agent works on a local account
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $label,
        public readonly string $href,
        public readonly string $closeUrl,
        public readonly string $moveUrl,
        public readonly Option $count,
        public readonly Option $mark,
        public readonly bool $isWorking,
        public readonly bool $isOnline,
        public readonly bool $isLocal,
    ) {}

    /**
     * The tab of an inbox's chat, read with its unread count, with its agent's mark and whether that agent works; the
     * open chat's tab shows no unread count, as its messages are read as they arrive.
     *
     * @param  InboxResource  $inbox
     * @param  Option<DriverMarkData>  $mark
     * @param  bool  $isWorking
     * @param  bool  $isOnline
     * @param  bool  $isLocal
     * @param  bool  $isOpen
     * @return self
     */
    public static function ofInbox(
        InboxResource $inbox,
        Option $mark,
        bool $isWorking,
        bool $isOnline,
        bool $isLocal,
        bool $isOpen,
    ): self {
        $href = route('chats.show', $inbox->id);
        $closeUrl = route('chats.close', $inbox->id);
        $moveUrl = route('chats.move', $inbox->id);
        $count = self::unreadCountOf($inbox, $isOpen);

        return new self(
            $inbox->id,
            $inbox->label,
            $href,
            $closeUrl,
            $moveUrl,
            $count,
            $mark,
            $isWorking,
            $isOnline,
            $isLocal,
        );
    }

    /**
     * The messages the viewer has not read; none when every one is read, as in the chat that is open.
     *
     * @param  InboxResource  $inbox
     * @param  bool  $isOpen
     * @return Option<int>
     */
    private static function unreadCountOf(InboxResource $inbox, bool $isOpen): Option
    {
        if ($isOpen) {
            return new None();
        }

        return $inbox->unreadCount->filter(self::isUnread(...));
    }

    /**
     * Whether the count names messages the viewer has not read.
     */
    private static function isUnread(int $count): bool
    {
        return $count > 0;
    }
}
