<?php

declare(strict_types=1);

namespace Tests\Fixtures\Skills\Guide;

use App\Skills\Support\Reads\Data\MarkdownExcerpt;
use App\Skills\Conditions\SkillConditionFactory;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Dtos\SkillSectionList;
use App\Skills\Data\SkillSection;

/**
 * The guide fixture skill under another class name, with the same key and text.
 */
final readonly class RenamedGuideSkill implements Skill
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
