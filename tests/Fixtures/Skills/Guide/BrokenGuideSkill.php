<?php

declare(strict_types=1);

namespace Tests\Fixtures\Skills\Guide;

use App\Deprecated\Skills\Support\Reads\Data\MarkdownExcerpt;
use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;
use App\Deprecated\Skills\Data\SkillSection;

/**
 * A shipped fixture skill whose Markdown part names a heading that is not there.
 */
final class BrokenGuideSkill implements Skill
{
    public function key(): string
    {
        return 'journal-guide';
    }

    public function name(): string
    {
        return 'Guide';
    }

    public function description(): string
    {
        return 'Broken on purpose.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::listed(
            SkillSection::markdown('missing', 'Missing', MarkdownExcerpt::heading('guide.md', ['Guide', 'Nowhere'])),
        );
    }
}
