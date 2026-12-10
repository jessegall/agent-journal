<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Skills;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\MandatorySkill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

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
