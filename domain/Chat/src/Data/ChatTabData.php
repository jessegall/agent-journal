<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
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
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $label,
        public readonly string $href,
        public readonly string $closeUrl,
        public readonly string $moveUrl,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $count,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $mark,
        public readonly bool $isWorking,
    ) {}

    /**
     * The tab of an inbox's chat, read with its unread count, with its agent's mark and whether that agent works.
     *
     * @param  Inbox  $inbox
     * @param  Option<DriverMarkData>  $mark
     * @param  bool  $isWorking
     * @return self
     */
    public static function ofInbox(Inbox $inbox, Option $mark, bool $isWorking): self
    {
        $href = route('chats.show', $inbox->id);
        $closeUrl = route('chats.close', $inbox->id);
        $moveUrl = route('chats.move', $inbox->id);
        $count = Option::fromValue($inbox->unread_count, 0);

        return new self(
            $inbox->id,
            $inbox->label,
            $href,
            $closeUrl,
            $moveUrl,
            $count,
            $mark,
            $isWorking,
        );
    }
}
