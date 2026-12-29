<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A record that was made of a message, such as a task: shown below the message as a link that opens it beside the chat.
 */
#[TypeScript]
final class ChatMessageRecordData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $title,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $href,
    ) {}

    /**
     * The record as its card shows it, opened at the address.
     */
    public static function ofCard(RecordCardData $card, string $href): self
    {
        return new self($card->label, $card->title, $card->icon, $href);
    }
}
