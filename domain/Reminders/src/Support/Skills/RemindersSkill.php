<?php

declare(strict_types=1);

namespace Domain\Reminders\Support\Skills;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;

/**
 * The Reminders domain's skill, written in resources/skills/reminders.md.
 *
 * @deprecated
 */
final class RemindersSkill implements Skill
{
    public function key(): string
    {
        return 'journal-reminders';
    }

    public function name(): string
    {
        return 'Reminders';
    }

    public function description(): string
    {
        return 'Read when the user asks for a reminder.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('reminders.md');
    }
}
