<?php

declare(strict_types=1);

namespace App\Skills\Dtos;

use App\Skills\Contracts\SkillCondition;
use App\Skills\Enums\SkillOrigin;
use Spatie\LaravelData\Dto;

/**
 * One skill of the catalogue as readers see it: key, name, owner, whether it is shipped or stored, description, its
 * checked condition, its current revision (stored skills only; a shipped skill has none) and rendered text.
 *
 * @deprecated
 */
final class SkillEntry extends Dto
{
    public function __construct(
        public readonly SkillKey $key,
        public readonly string $name,
        public readonly string $owner,
        public readonly SkillOrigin $origin,
        public readonly string $description,
        public readonly SkillCondition $condition,
        public readonly int|null $revision,
        public readonly RenderedSkill $rendered,
        public readonly bool $isMandatory,
    ) {}

    /**
     * This skill's rendered text as the draft of a copy: one section holding the text below its title, with the same
     * name, description and condition. The copy is a snapshot of these bytes.
     */
    public function copyDraft(): SkillDraft
    {
        $body = (string) preg_replace('/\A---\n.*?\n---\n\n# [^\n]*\n\n/s', '', $this->rendered->markdown, 1);

        $sections = [new SectionDraft('copied', $this->name, rtrim($body, "\n"))];
        $condition = json_encode($this->condition->toArray(), JSON_THROW_ON_ERROR);

        return new SkillDraft(
            $this->name,
            $this->description,
            $sections,
            $condition,
        );
    }
}
