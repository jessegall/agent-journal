<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Contracts;

use App\Deprecated\Skills\Dtos\SkillConditionDefinition;

/**
 * A domain or module that supplies named condition types, such as plans.active-plan, for skills to use.
 *
 * @deprecated
 */
interface SkillConditionProvider
{
    /**
     * @return list<SkillConditionDefinition>
     */
    public function skillConditions(): array;
}
