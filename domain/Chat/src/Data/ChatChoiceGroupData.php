<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A titled run of chats in the list of chats, such as the ones that need the viewer.
 */
#[TypeScript]
final class ChatChoiceGroupData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<ChatTabData>  $items
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(ChatTabData::class)]
        public readonly array $items,
    ) {}

    /**
     * A group of the chats under the label.
     *
     * @param  string  $label
     * @param  array<int, ChatTabData>  $chats
     * @return self
     */
    public static function ofChats(string $label, array $chats): self
    {
        return new self($label, array_values($chats));
    }
}
