<?php

declare(strict_types=1);

namespace App\Skills\Shipped;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

/**
 * Core's journal-profiles skill, written in resources/skills/core/profiles.md.
 */
final class ProfilesSkill implements Skill
{
    public function key(): string
    {
        return 'journal-profiles';
    }

    public function name(): string
    {
        return 'Profiles';
    }

    public function description(): string
    {
        return 'Read before choosing or changing an agent profile.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::dispatchesWork();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('core/profiles.md');
    }
}
