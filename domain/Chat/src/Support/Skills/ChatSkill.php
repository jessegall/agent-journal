<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Skills;

use App\Skills\Conditions\Conditions;
use App\Skills\Contracts\MandatorySkill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSections;

/**
 * The Chat domain's skill, written in resources/skills/messages.md.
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
        return 'Read before reading or answering messages.';
    }

    public function condition(): SkillCondition
    {
        return Conditions::everyone();
    }

    public function sections(): SkillSections
    {
        return SkillSections::fromFile('messages.md');
    }
}
