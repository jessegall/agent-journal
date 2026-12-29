<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the page of a design system shows of its newest version.
 */
#[TypeScript]
final class SystemPageData extends JournalData
{
    /**
     * @param  string  $chosenLine
     * @param  string  $versionLine
     * @param  Option<SystemActionData>  $newer
     * @param  list<RuleLineData>  $rules
     * @param  Option<SystemActionData>  $approve
     * @param  list<SystemGetData>  $gets
     * @param  list<SwatchData>  $colours
     * @param  list<string>  $fonts
     * @param  list<SystemPartData>  $parts
     */
    public function __construct(
        public readonly string $chosenLine,
        public readonly string $versionLine,
        public readonly Option $newer,
        #[DataCollectionOf(RuleLineData::class)]
        public readonly array $rules,
        public readonly Option $approve,
        #[DataCollectionOf(SystemGetData::class)]
        public readonly array $gets,
        #[DataCollectionOf(SwatchData::class)]
        public readonly array $colours,
        public readonly array $fonts,
        #[DataCollectionOf(SystemPartData::class)]
        public readonly array $parts,
    ) {}
}
