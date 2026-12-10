<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Skills;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\MandatorySkill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

/**
 * The Plans domain's skill: what a plan is and how its work is held.
 *
 * @deprecated
 */
final class PlanSkill implements MandatorySkill
{
    public function key(): string
    {
        return 'journal-plans';
    }

    public function name(): string
    {
        return 'Plans';
    }

    public function description(): string
    {
        return 'Read before assigning or starting plan work.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('plans.md');
    }
}
