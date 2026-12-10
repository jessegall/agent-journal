<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Shipped;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;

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
