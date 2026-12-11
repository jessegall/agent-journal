<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Inboxes\Models\Inbox;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat in the chat page's tabs: its inbox, its name and its address.
 */
#[TypeScript]
final class ChatTabData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $label,
        public readonly string $href,
    ) {}

    /**
     * The tab of an inbox's chat.
     */
    public static function ofInbox(Inbox $inbox): self
    {
        $href = route('chats.show', $inbox->id);

        return new self($inbox->id, $inbox->label, $href);
    }
}
