<?php

declare(strict_types=1);

namespace App\Skills\Shipped;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

/**
 * Core's journal-skills skill, written in resources/skills/core/skills.md.
 *
 * @deprecated
 */
final class SkillsSkill implements Skill
{
    public function key(): string
    {
        return 'journal-skills';
    }

    public function name(): string
    {
        return 'Skills';
    }

    public function description(): string
    {
        return 'Read when you need to choose or load a skill.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('core/skills.md');
    }
}
