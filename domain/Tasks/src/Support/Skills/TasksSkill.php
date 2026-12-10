<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Skills;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\MandatorySkill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

/**
 * The Tasks domain's skill, written in resources/skills/tasks.md.
 *
 * @deprecated
 */
final class TasksSkill implements MandatorySkill
{
    public function key(): string
    {
        return 'journal-tasks';
    }

    public function name(): string
    {
        return 'Tasks';
    }

    public function description(): string
    {
        return 'Read when you receive a task or need to update one.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('tasks.md');
    }
}
