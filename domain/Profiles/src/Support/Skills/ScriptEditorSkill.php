<?php

declare(strict_types=1);

namespace Domain\Profiles\Support\Skills;

use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;

/**
 * @deprecated
 */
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
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('script-editor.md');
    }
}
