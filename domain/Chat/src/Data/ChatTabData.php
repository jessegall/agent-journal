<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use Domain\Inboxes\Models\Inbox;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat in the chat page's tabs: its inbox, its name, its address and how many of its messages the viewer has not read.
 */
#[TypeScript]
final class ChatTabData extends Data
{
    /**
     * @param  Option<int>  $count  the messages the viewer has not read; none when every one is read
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $label,
        public readonly string $href,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $count,
    ) {}

    /**
     * The tab of an inbox's chat, read with its unread count.
     */
    public static function ofInbox(Inbox $inbox): self
    {
        $href = route('chats.show', $inbox->id);
        $count = Option::fromValue($inbox->unread_count, 0);

        return new self($inbox->id, $inbox->label, $href, $count);
    }
}
