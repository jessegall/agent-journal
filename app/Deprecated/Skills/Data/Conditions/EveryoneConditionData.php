<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data\Conditions;

use App\Deprecated\Skills\Conditions\EveryoneSkillCondition;
use App\Deprecated\Skills\Data\Conditions\StoredConditionData;

/**
 * The stored condition that matches everyone.
 *
 * @deprecated
 */
final class EveryoneConditionData extends StoredConditionData
{
    public function __construct(public readonly int $version)
    {
        $this->type = EveryoneSkillCondition::TYPE;
    }
}
