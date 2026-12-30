<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The fonts and sizes of text of a design system.
 */
#[TypeScript]
final class SystemTypeData extends JournalData
{
    /**
     * @param  list<SystemFontData>  $fonts
     * @param  list<int>  $weights
     * @param  list<SystemStepData>  $steps
     */
    public function __construct(
        #[DataCollectionOf(SystemFontData::class)]
        public readonly array $fonts,
        public readonly array $weights,
        #[DataCollectionOf(SystemStepData::class)]
        public readonly array $steps,
    ) {}
}
