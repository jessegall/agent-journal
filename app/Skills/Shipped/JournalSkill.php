<?php

declare(strict_types=1);

namespace App\Skills\Shipped;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\MandatorySkill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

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
