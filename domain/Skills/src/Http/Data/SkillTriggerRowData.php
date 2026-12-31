<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Triggers\Data\TriggerChipData;
use App\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One trigger of a skill as its page shows it.
 */
#[TypeScript]
final class SkillTriggerRowData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Icon  $icon
     * @param  list<TriggerChipData>  $chips
     * @param  array<string, mixed>  $row  the row as it is saved, sent back as it is
     * @param  bool  $isBuiltIn
     * @param  bool  $isAvailable
     * @param  Option<string>  $onlyFor  the name of the one agent it holds for
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly Icon $icon,
        #[DataCollectionOf(TriggerChipData::class)]
        public readonly array $chips,
        #[LiteralTypeScriptType('Record<string, unknown>')]
        #[RawData('a saved row, which the page sends back as it came')]
        public readonly array $row,
        public readonly bool $isBuiltIn,
        public readonly bool $isAvailable,
        public readonly Option $onlyFor,
    ) {}
}
