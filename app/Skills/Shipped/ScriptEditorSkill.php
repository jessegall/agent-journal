<?php

declare(strict_types=1);

namespace App\Skills\Shipped;

use App\Profiles\Data\ProfileBase;
use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

final class ScriptEditorSkill implements Skill
{
    public function key(): string
    {
        return 'journal-script-editor';
    }

    public function name(): string
    {
        return 'Script editor';
    }

    public function description(): string
    {
        return 'Read before editing or testing a profile script.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::profileBases(ProfileBase::scriptEditor());
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('core/script-editor.md');
    }
}
