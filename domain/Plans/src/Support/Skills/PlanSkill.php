<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Skills;

use App\Profiles\Data\ProfileBase;
use App\Skills\Conditions\Conditions;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSections;

/**
 * The Plans domain's skill: what a plan is and how its work is held.
 */
final class PlanSkill implements Skill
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
        return 'Read before working with plans.';
    }

    public function condition(): SkillCondition
    {
        return Conditions::any(Conditions::dispatchesWork(), Conditions::profileBases(ProfileBase::writingSubagent()));
    }

    public function sections(): SkillSections
    {
        return SkillSections::fromFile('plans.md');
    }
}
