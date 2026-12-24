<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something an automation can do, as the form offers it.
 */
#[TypeScript]
final class ChatAutomationActionData extends JournalData
{
    /**
     * @param  string  $value
     * @param  string  $label
     * @param  bool  $needsText  whether it does nothing without a text
     * @param  Icon  $icon
     * @param  bool  $sendsToChat  whether it can write in another chat
     * @param  bool  $namesRecipient  whether it is for the one who made the automation
     * @param  array<string, string>  $joints  the word before the value of a field, by the name of the field
     * @param  list<CreationFieldData>  $fields
     * @param  list<string>  $required
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly bool $needsText,
        public readonly Icon $icon,
        public readonly bool $sendsToChat,
        public readonly bool $namesRecipient,
        #[LiteralTypeScriptType('Record<string, string>')]
        public readonly array $joints,
        #[DataCollectionOf(CreationFieldData::class)]
        public readonly array $fields = [],
        public readonly array $required = [],
    ) {}
}
