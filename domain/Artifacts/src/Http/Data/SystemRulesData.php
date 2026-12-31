<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\OutlineEntryData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The rules of a design system as written text with its headings.
 */
#[TypeScript]
final class SystemRulesData extends JournalData
{
    /**
     * @param  Option<string>  $html
     * @param  list<OutlineEntryData>  $outline
     */
    public function __construct(
        public readonly Option $html,
        #[DataCollectionOf(OutlineEntryData::class)]
        public readonly array $outline,
    ) {}
}
