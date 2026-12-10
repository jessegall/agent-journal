<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Shipped;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;

/**
 * Core's shell skill for running commands and reading their output, written in resources/skills/core/shell.md.
 *
 * @deprecated
 */
final class ShellSkill implements Skill
{
    public function key(): string
    {
        return 'journal-shell';
    }

    public function name(): string
    {
        return 'Shell';
    }

    public function description(): string
    {
        return 'Read before running shell commands or reading their output.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('core/shell.md');
    }
}
