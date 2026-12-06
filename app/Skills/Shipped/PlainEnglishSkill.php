<?php

declare(strict_types=1);

namespace App\Skills\Shipped;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

/**
 * The skill on naming code and writing messages in plain English, written in resources/skills/core/plain-english.md.
 */
final class PlainEnglishSkill implements Skill
{
    public function key(): string
    {
        return 'journal-plain-english';
    }

    public function name(): string
    {
        return 'Plain English';
    }

    public function description(): string
    {
        return 'Read before naming code or writing a message, comment or commit message.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('core/plain-english.md');
    }
}
