<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What is asked before the address of the journal changes or closes: which chats that ends or stops, and which go on.
 */
#[TypeScript]
final class AddressQuestionData extends JournalData
{
    /**
     * @param  string  $title  with :name in it where the user name that is typed belongs
     * @param  string  $endsLabel
     * @param  list<AddressedChatData>  $ends
     * @param  list<AddressedChatData>  $stays
     * @param  string  $confirm
     * @param  Option<string>  $oldAddress  none where the address only closes
     * @param  Option<string>  $newAddress  none while it is not known yet
     */
    public function __construct(
        public readonly string $title,
        public readonly string $endsLabel,
        #[DataCollectionOf(AddressedChatData::class)]
        public readonly array $ends,
        #[DataCollectionOf(AddressedChatData::class)]
        public readonly array $stays,
        public readonly string $confirm,
        public readonly Option $oldAddress = new None(),
        public readonly Option $newAddress = new None(),
    ) {}
}
