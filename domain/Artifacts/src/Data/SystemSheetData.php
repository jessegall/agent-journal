<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\OutlineEntryData;
use Domain\Artifacts\Http\Data\SystemMeasureData;
use Domain\Artifacts\Http\Data\SystemStepData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What the page of a design system shows of one version, as it is kept.
 */
final class SystemSheetData extends JournalData
{
    /**
     * @param  list<string>  $themes
     * @param  list<SheetColourData>  $colours
     * @param  array<string, string>  $families
     * @param  bool  $hasFontFile
     * @param  list<SystemStepData>  $styles
     * @param  list<SystemMeasureData>  $radius
     * @param  list<SystemMeasureData>  $spacing
     * @param  list<SheetShadowData>  $shadows
     * @param  list<SystemMeasureData>  $sizes
     * @param  array<string, SheetComponentData>  $components
     * @param  Option<string>  $tagline
     * @param  Option<string>  $rules
     * @param  Option<string>  $rulesHtml
     * @param  list<OutlineEntryData>  $outline
     * @param  int  $rulesLines
     * @param  bool  $rulesTaken
     */
    public function __construct(
        public readonly array $themes,
        #[DataCollectionOf(SheetColourData::class)]
        public readonly array $colours,
        #[KeyedByName('the name of each font')]
        public readonly array $families,
        public readonly bool $hasFontFile,
        #[DataCollectionOf(SystemStepData::class)]
        public readonly array $styles,
        #[DataCollectionOf(SystemMeasureData::class)]
        public readonly array $radius,
        #[DataCollectionOf(SystemMeasureData::class)]
        public readonly array $spacing,
        #[DataCollectionOf(SheetShadowData::class)]
        public readonly array $shadows,
        #[DataCollectionOf(SystemMeasureData::class)]
        public readonly array $sizes,
        #[KeyedByName('the name of each component'), DataCollectionOf(SheetComponentData::class)]
        public readonly array $components,
        public readonly Option $tagline,
        public readonly Option $rules,
        public readonly Option $rulesHtml,
        #[DataCollectionOf(OutlineEntryData::class)]
        public readonly array $outline,
        public readonly int $rulesLines,
        public readonly bool $rulesTaken,
    ) {}
}
