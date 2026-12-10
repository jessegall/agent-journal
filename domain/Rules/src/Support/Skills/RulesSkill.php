<?php

declare(strict_types=1);

namespace Domain\Rules\Support\Skills;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

/**
 * The Rules domain's skill, written in resources/skills/rules.md.
 *
 * @deprecated
 */
final class RulesSkill implements Skill
{
    public function key(): string
    {
        return 'journal-rules';
    }

    public function name(): string
    {
        return 'Rules';
    }

    public function description(): string
    {
        return 'Read before checking or proposing project rules.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('rules.md');
    }
}
