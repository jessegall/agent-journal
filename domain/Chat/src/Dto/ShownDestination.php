<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalDto;
use App\Enums\Icon;
use Domain\Chat\Data\RecordCardData;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Illuminate\Support\Uri;

/**
 * What a pin opens as the chat shows it: where it goes in a few words, its icon and its address.
 */
final class ShownDestination extends JournalDto
{
    public function __construct(
        public readonly string $source,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $href,
    ) {}

    /**
     * A web address, named by its host.
     */
    public static function ofWebAddress(string $address): self
    {
        $host = (string) Uri::of($address)->host();

        return new self($host, Icon::OpenOutside, $address);
    }

    /**
     * A record as its card shows it, opened at the address.
     */
    public static function ofCard(RecordCardData $card, string $href): self
    {
        return new self($card->label, $card->icon, $href);
    }

    /**
     * A message of the chat.
     */
    public static function ofMessage(MessageHeader $message): self
    {
        $href = route('chats.messages.show', [
            'inbox' => $message->inboxId,
            'message' => $message->id,
        ]);

        return new self(__('chat.pin.message'), Icon::Speech, $href);
    }
}
