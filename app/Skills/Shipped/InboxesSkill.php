<?php

declare(strict_types=1);

namespace App\Skills\Shipped;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\MandatorySkill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

/**
 * Core's inboxes skill for inboxes and subagents, written in resources/skills/core/inboxes.md.
 *
 * @deprecated
 */
final class InboxesSkill implements MandatorySkill
{
    public function key(): string
    {
        return 'journal-inboxes';
    }

    public function name(): string
    {
        return 'Inboxes';
    }

    public function description(): string
    {
        return 'Read before starting a subagent, doing a subagent assignment or responding to its result.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('core/inboxes.md');
    }
}
