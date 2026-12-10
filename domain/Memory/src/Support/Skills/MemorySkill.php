<?php

declare(strict_types=1);

namespace Domain\Memory\Support\Skills;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

/**
 * The Memory domain's skill, written in resources/skills/memory.md.
 *
 * @deprecated
 */
final class MemorySkill implements Skill
{
    public function key(): string
    {
        return 'journal-memory';
    }

    public function name(): string
    {
        return 'Memory';
    }

    public function description(): string
    {
        return 'Read before saving or reviewing memories.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('memory.md');
    }
}
