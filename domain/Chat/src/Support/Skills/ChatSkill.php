<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Skills;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\MandatorySkill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;

/**
 * The Chat domain's skill, written in resources/skills/messages.md.
 *
 * @deprecated
 */
final class ChatSkill implements MandatorySkill
{
    public function key(): string
    {
        return 'journal-messages';
    }

    public function name(): string
    {
        return 'Messages';
    }

    public function description(): string
    {
        return 'Read when you have messages to read or answer.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('messages.md');
    }
}
