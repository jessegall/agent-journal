<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The examples that can become automations, the chats they can stand in, and what each lacks in the chosen one.
 */
#[TypeScript]
final class UseExampleData extends JournalData
{
    /**
     * @param  list<AutomationExampleData>  $examples
     * @param  array<string, string>  $obstacles  what an example lacks in the chat, by its key
     * @param  list<AutomationStartPlaceData>  $places
     * @param  Option<string>  $place  the chosen chat; none for a user without one
     * @param  string  $createHref
     */
    public function __construct(
        #[DataCollectionOf(AutomationExampleData::class)]
        public readonly array $examples,
        #[KeyedByName('the key of each example'), LiteralTypeScriptType('Record<string, string>')]
        public readonly array $obstacles,
        #[DataCollectionOf(AutomationStartPlaceData::class)]
        public readonly array $places,
        public readonly Option $place,
        public readonly string $createHref,
    ) {}
}
