<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Marks;

use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Dtos\SkillEntry;
use App\Deprecated\Skills\FrontMatter;
use App\Deprecated\Support\MarkdownText;
use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Data\MarkSubject;
use Domain\Chat\Enums\MarkSubjectType;
use Domain\Chat\Support\Cards\DestinationArgument;
use Domain\Chat\Support\Cards\DockDestination;
use Domain\Chat\Support\Cards\RichText;
use Domain\Chat\Support\Cards\Subtitle;

/**
 * What a chat mark's dialog shows under its header: the text of the skill it names with a button to open the skill,
 * else the detail its snapshot keeps.
 *
 * @deprecated
 */
final readonly class MarkContent
{
    private const string SKILL_PAGE = 'accounts.skill';

    public function __construct(private SkillCatalogue $skills) {}

    /**
     * @return list<DockElement>
     */
    public function elementsOf(MarkSnapshot $shown): array
    {
        $skill = $this->skillOf($shown->subject);

        if ($skill !== null) {
            return $this->skillElements($skill);
        }

        if (! $this->hasDetail($shown)) {
            return [];
        }

        return [new Subtitle('detail', $shown->detail)];
    }

    /**
     * The skill a mark names, while the journal still has it.
     */
    private function skillOf(MarkSubject|null $subject = null): SkillEntry|null
    {
        if ($subject?->type !== MarkSubjectType::Skill) {
            return null;
        }

        foreach ($this->skills->all() as $skill) {
            if ($this->matchesSkillKey($skill, $subject)) {
                return $skill;
            }
        }

        return null;
    }

    /**
     * @return list<DockElement>
     */
    private function skillElements(SkillEntry $skill): array
    {
        $body = FrontMatter::without($skill->rendered->markdown);
        $html = MarkdownText::body($body)->toSafeHtml();

        return [new RichText('skill', $html)];
    }

    /**
     * The page a mark's dialog links to with Inspect: the skill it loaded, while the journal still has it.
     */
    public function destinationOf(MarkSnapshot $shown): DockDestination|null
    {
        $skill = $this->skillOf($shown->subject);

        if ($skill === null) {
            return null;
        }

        $argument = new DestinationArgument('skill', $skill->key->key);

        return new DockDestination(self::SKILL_PAGE, $argument);
    }

    private function hasDetail(MarkSnapshot $shown): bool
    {
        return $shown->detail !== '';
    }

    private function matchesSkillKey(SkillEntry $skill, MarkSubject $subject): bool
    {
        return $skill->key->key === $subject->key;
    }
}
