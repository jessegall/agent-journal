<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Shipped;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\MandatorySkill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;

/**
 * Core's journal skill, written in resources/skills/core/journal.md.
 *
 * @deprecated
 */
final class JournalSkill implements MandatorySkill
{
    public function key(): string
    {
        return 'journal';
    }

    public function name(): string
    {
        return 'Journal';
    }

    public function description(): string
    {
        return 'Read at the start of a session and before using journal records for the first time.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('core/journal.md');
    }
}
