<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SectionDraft;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Dtos\SkillSectionList;

/**
 * A submitted draft seen as a skill, so it is rendered and checked against every limit before anything is saved.
 *
 * @deprecated
 */
final readonly class DraftSkill implements Skill
{
    public function __construct(
        private string $key,
        private SkillDraft $draft,
        private SkillCondition $condition,
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function name(): string
    {
        return $this->draft->name;
    }

    public function description(): string
    {
        return $this->draft->description;
    }

    public function condition(): SkillCondition
    {
        return $this->condition;
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::listed(
            ...array_map(fn (SectionDraft $section) => $section->toSection(), $this->draft->sections),
        );
    }
}
