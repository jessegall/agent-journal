<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Dto\ShownDestination;
use Domain\Chat\Models\ChatPin;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something pinned at the top of a chat, as its bar shows it: its words, where they go, who pinned it and when.
 */
#[TypeScript]
final class ChatPinData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $text
     * @param  string  $source  where it goes, such as the host of a web address
     * @param  Icon  $icon
     * @param  string  $href
     * @param  string  $authorName
     * @param  string  $pinnedAt
     * @param  Option<PageActionData>  $close  none for someone who reads along
     */
    public function __construct(
        public readonly string $key,
        public readonly string $text,
        public readonly string $source,
        public readonly Icon $icon,
        public readonly string $href,
        public readonly string $authorName,
        public readonly string $pinnedAt,
        public readonly Option $close,
    ) {}

    /**
     * The pin with how its destination shows.
     */
    public static function ofPin(ChatPin $pin, ShownDestination $shown, string $authorName, bool $mayClose): self
    {
        return new self(
            $pin->id,
            $pin->text,
            $shown->source,
            $shown->icon,
            $shown->href,
            $authorName,
            $pin->pinned_at->toIso8601String(),
            Option::when($mayClose, static fn (): PageActionData => self::closeOf($pin)),
        );
    }

    /**
     * The action that closes the pin for everyone in the chat.
     */
    private static function closeOf(ChatPin $pin): PageActionData
    {
        return PageActionData::ofCommand(
            __('chat.pin.close_label'),
            DeleteChatPinCommand::class,
            $pin->id,
            ['inbox' => $pin->inbox_id],
        );
    }
}
