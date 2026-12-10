<?php

declare(strict_types=1);

namespace Domain\Sequences\Support\Skills;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;

/**
 * The Sequences domain's skill, written in resources/skills/sequences.md.
 *
 * @deprecated
 */
final class SequencesSkill implements Skill
{
    public function key(): string
    {
        return 'journal-sequences';
    }

    public function name(): string
    {
        return 'Sequences';
    }

    public function description(): string
    {
        return 'Read before following a sequence.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('sequences.md');
    }
}
