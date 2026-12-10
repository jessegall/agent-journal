<?php

declare(strict_types=1);

namespace App\Skills\Data\Conditions;

use App\Skills\Conditions\EveryoneSkillCondition;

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
