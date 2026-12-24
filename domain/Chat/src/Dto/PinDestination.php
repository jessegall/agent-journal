<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Str;

/**
 * What a pin opens: a web address, or a record or message by the text of its reference.
 */
final class PinDestination extends JournalDto
{
    /**
     * The protocols a web address may have.
     */
    private const array WEB_PROTOCOLS = ['http', 'https'];

    public function __construct(public readonly string $text) {}

    /**
     * Whether the pin opens a page on the web.
     */
    public function isWebAddress(): bool
    {
        return Str::isUrl($this->text, self::WEB_PROTOCOLS);
    }

    /**
     * Whether the pin opens a message of the journal.
     */
    public function isMessage(): bool
    {
        return $this->reference()->filter(self::isOfMessage(...))->isDefined();
    }

    /**
     * The record or message it names; none for a web address and any other text.
     *
     * @return Option<RecordReference>
     */
    public function reference(): Option
    {
        return RecordReference::findInText($this->text)->filterNot($this->isWebAddress(...));
    }

    /**
     * Whether the reference is of a message.
     */
    private static function isOfMessage(RecordReference $reference): bool
    {
        return $reference->isOf(Message::class);
    }
}
