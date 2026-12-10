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
 * A fixture skill with one written section and one taken from a heading of a Markdown file.
 */
final readonly class GuideSkill implements Skill
{
    /**
     * @param  list<string>  $headingPath
     */
    public function __construct(
        private string $file = 'guide.md',
        private array $headingPath = ['Guide', 'Failure', 'Retry'],
        private string $description = 'Read before you retry.',
    ) {}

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
        return $this->description;
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        $sections = SkillSection::text('purpose', 'Purpose', "A guide to retrying.\r\n");
        $markdown = SkillSection::markdown('retry', 'Retrying', MarkdownExcerpt::heading($this->file, $this->headingPath));
        return SkillSectionList::listed(
            $sections,
            $markdown,
        );
    }
}
