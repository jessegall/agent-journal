<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data\Conditions;

use App\Deprecated\Skills\Conditions\NegatedSkillCondition;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use App\Deprecated\Skills\Data\Conditions\StoredConditionData;

/**
 * A stored condition that holds when its one child does not.
 *
 * @deprecated
 */
final class NegatedConditionData extends StoredConditionData
{
    /**
     * @param  list<StoredConditionData>  $children
     */
    public function __construct(
        public readonly int $version,
        #[DataCollectionOf(StoredConditionData::class)]
        public readonly array $children,
    ) {
        $this->type = NegatedSkillCondition::TYPE;
    }
}
