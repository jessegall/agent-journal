<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data\Conditions;

use App\Deprecated\Skills\Conditions\AllSkillCondition;
use App\Deprecated\Skills\Conditions\AnySkillCondition;
use App\Deprecated\Skills\Conditions\EveryoneSkillCondition;
use App\Deprecated\Skills\Conditions\NamedSkillCondition;
use App\Deprecated\Skills\Conditions\NegatedSkillCondition;
use Spatie\LaravelData\Attributes\PropertyForMorph;
use Spatie\LaravelData\Contracts\PropertyMorphableData;
use Spatie\LaravelData\Data;
use App\Deprecated\Skills\Data\Conditions\EveryoneConditionData;
use App\Deprecated\Skills\Data\Conditions\ConditionGroupData;
use App\Deprecated\Skills\Data\Conditions\NegatedConditionData;
use App\Deprecated\Skills\Data\Conditions\NamedConditionData;
use App\Deprecated\Skills\Data\Conditions\KeyedConditionData;

/**
 * A skill condition as a revision stores it, in the wire format ConditionTree reads: each node chosen by its type.
 * ConditionTree validates it and turns it into the condition that is evaluated.
 *
 * @deprecated
 */
abstract class StoredConditionData extends Data implements PropertyMorphableData
{
    /**
     * The property the data is morphed by, as the library hands it to morph() before any data exists.
     */
    private const string MORPHED_BY = 'type';

    #[PropertyForMorph]
    public string $type;

    /**
     * @param  array<string, mixed>  $properties
     */
    public static function morph(array $properties): string
    {
        return match ($properties[self::MORPHED_BY]) {
            EveryoneSkillCondition::TYPE => EveryoneConditionData::class,
            AllSkillCondition::TYPE, AnySkillCondition::TYPE => ConditionGroupData::class,
            NegatedSkillCondition::TYPE => NegatedConditionData::class,
            NamedSkillCondition::TYPE => NamedConditionData::class,
            default => KeyedConditionData::class,
        };
    }
}
