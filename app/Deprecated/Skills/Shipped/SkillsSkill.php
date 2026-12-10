<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Shipped;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;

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
