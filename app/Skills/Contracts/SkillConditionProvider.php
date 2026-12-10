<?php

declare(strict_types=1);

namespace App\Skills\Contracts;

use App\Skills\Dtos\SkillConditionDefinition;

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
