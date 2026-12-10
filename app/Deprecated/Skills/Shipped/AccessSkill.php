<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Shipped;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;

/**
 * The Access domain's skill, written in resources/skills/access.md.
 *
 * @deprecated
 */
final class AccessSkill implements Skill
{
    public function key(): string
    {
        return 'journal-access';
    }

    public function name(): string
    {
        return 'Access';
    }

    public function description(): string
    {
        return 'Read before handling a request about access to the journal.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('core/access.md');
    }
}
