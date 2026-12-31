<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The best components, rules and values for some words, each list with how many more there are.
 */
final class SystemFoundData extends JournalData
{
    /**
     * @param  list<FoundComponentData>  $components
     * @param  int  $moreComponents
     * @param  list<string>  $rules
     * @param  int  $moreRules
     * @param  array<string, mixed>  $values
     * @param  int  $moreValues
     */
    public function __construct(
        #[DataCollectionOf(FoundComponentData::class)]
        public readonly array $components,
        public readonly int $moreComponents,
        public readonly array $rules,
        public readonly int $moreRules,
        #[KeyedByName('each value as group.name')]
        public readonly array $values,
        public readonly int $moreValues,
    ) {}
}
