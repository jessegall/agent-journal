<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\CreationFieldData;
use Domain\Automation\AutomationDomain;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something an automation can do, as the form offers it.
 */
#[TypeScript]
#[RequiresOptionalDomain(AutomationDomain::class)]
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
