<?php

declare(strict_types=1);

namespace App\Skills\Shipped;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

/**
 * Core's skill for writing the reader of a classified program, written in resources/skills/core/shell-readers.md.
 *
 * @deprecated
 */
final class ShellReadersSkill implements Skill
{
    public function key(): string
    {
        return 'journal-shell-readers';
    }

    public function name(): string
    {
        return 'Shell readers';
    }

    public function description(): string
    {
        return 'Read before writing a reader for a program’s output.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('core/shell-readers.md');
    }
}
