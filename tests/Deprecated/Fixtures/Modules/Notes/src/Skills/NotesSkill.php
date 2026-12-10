<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Skills;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;
use App\Deprecated\Skills\Data\SkillSection;

/**
 * The Notes module's one skill: how an agent keeps its notes.
 */
final class NotesSkill implements Skill
{
    public function key(): string
    {
        return 'notes-writing';
    }

    public function name(): string
    {
        return 'Notes';
    }

    public function description(): string
    {
        return 'Read before writing notes.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::listed(
            SkillSection::text('purpose', 'Notes', 'A note keeps what an agent learned while it works.'),
        );
    }
}
