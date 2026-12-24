<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\CreationFieldData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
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
     * @param  list<CreationFieldData>  $fields
     * @param  list<string>  $required
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly bool $needsText,
        #[DataCollectionOf(CreationFieldData::class)]
        public readonly array $fields = [],
        public readonly array $required = [],
    ) {}
}
