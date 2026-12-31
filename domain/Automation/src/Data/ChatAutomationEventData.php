<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Triggers\Data\TriggerInputData;
use App\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One event trigger choice on the chat automation form.
 */
#[TypeScript]
final class ChatAutomationEventData extends JournalData
{
    /**
     * @param  string  $value
     * @param  string  $label
     * @param  Icon  $icon
     * @param  string  $group  the group the chooser offers it in
     * @param  list<TriggerInputData>  $inputs  the fields of its condition; none for one that asks nothing
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly Icon $icon,
        public readonly string $group,
        #[DataCollectionOf(TriggerInputData::class)]
        public readonly array $inputs = [],
    ) {}
}
