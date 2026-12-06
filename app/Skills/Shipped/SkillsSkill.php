<?php

declare(strict_types=1);

namespace App\Skills\Shipped;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSections;

/**
 * Core's journal-skills skill, written in resources/skills/core/skills.md.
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

    public function sections(): SkillSections
    {
        return SkillSections::fromFile('core/skills.md');
    }
}
