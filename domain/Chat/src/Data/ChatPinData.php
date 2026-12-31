<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Commands\OpenChatPin\OpenChatPinCommand;
use Domain\Chat\Dto\ShownDestination;
use Domain\Chat\Models\ChatPin;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something pinned at the top of a chat, as its bar shows it: its words, where they go, who pinned it and when,
 * and whether the viewer still has to open it.
 */
#[TypeScript]
final class ChatPinData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $text
     * @param  string  $source  where it goes, such as the host of a web address
     * @param  Icon|ExtensionIcon  $icon
     * @param  string  $href
     * @param  string  $authorName
     * @param  string  $pinnedAt
     * @param  Option<PageActionData>  $close  none for someone who reads along
     * @param  Option<PageActionData>  $open  records that the viewer opened a new pin; none for one that is not new
     */
    public function __construct(
        public readonly string $key,
        public readonly string $text,
        public readonly string $source,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $href,
        public readonly string $authorName,
        public readonly string $pinnedAt,
        public readonly Option $close,
        public readonly Option $open,
    ) {}

    /**
     * The pin with how its destination shows.
     */
    public static function ofPin(
        ChatPin $pin,
        ShownDestination $shown,
        string $authorName,
        bool $mayClose,
        bool $isNew,
    ): self {
        return new self(
            $pin->id,
            $pin->text,
            $shown->source,
            $shown->icon,
            $shown->href,
            $authorName,
            $pin->pinned_at->toIso8601String(),
            Option::when($mayClose, static fn (): PageActionData => self::closeOf($pin)),
            Option::when($isNew, static fn (): PageActionData => self::openOf($pin)),
        );
    }

    /**
     * The action that closes the pin for everyone in the chat.
     */
    private static function closeOf(ChatPin $pin): PageActionData
    {
        $close = PageActionData::ofCommand(
            __('core.frontend.words.close'),
            DeleteChatPinCommand::class,
            $pin->id,
            ['inbox' => $pin->inbox_id],
        );

        return $close->removing("pin:{$pin->id}:{$pin->pinned_at->getTimestamp()}");
    }

    /**
     * The action that records that the viewer opened the pin.
     */
    private static function openOf(ChatPin $pin): PageActionData
    {
        return PageActionData::ofCommand(
            __('core.frontend.words.open'),
            OpenChatPinCommand::class,
            $pin->id,
            [
                'chat' => $pin->inbox_id,
                ...ReaderActionAddress::QUIET,
            ],
        );
    }
}
