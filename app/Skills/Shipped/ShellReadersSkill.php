<?php

declare(strict_types=1);

namespace App\Skills\Shipped;

use App\Skills\Conditions\Conditions;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSections;

/**
 * Core's skill for writing the reader of a classified program, written in resources/skills/core/shell-readers.md.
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
        return 'Read before writing the reader of a program you classified.';
    }

    public function condition(): SkillCondition
    {
        return Conditions::everyone();
    }

    public function sections(): SkillSections
    {
        return SkillSections::fromFile('core/shell-readers.md');
    }
}
