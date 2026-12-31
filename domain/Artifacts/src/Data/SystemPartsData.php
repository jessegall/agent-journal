<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What one version of a design system holds, as it is kept: its components, values and rules.
 */
final class SystemPartsData extends JournalData
{
    /**
     * @param  list<SystemPartData>  $parts
     * @param  array<string, array<string, string>|string>  $values
     * @param  int  $valuesNotGiven
     * @param  list<SystemRuleData>  $rules
     * @param  Option<string>  $rulesText
     */
    public function __construct(
        #[DataCollectionOf(SystemPartData::class)]
        public readonly array $parts,
        #[KeyedByName('the group of values, such as color')]
        public readonly array $values,
        public readonly int $valuesNotGiven,
        #[DataCollectionOf(SystemRuleData::class)]
        public readonly array $rules,
        public readonly Option $rulesText,
    ) {}
}
