<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Shipped;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\MandatorySkill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;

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
