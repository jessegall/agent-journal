<?php

declare(strict_types=1);

namespace App\Skills\Data;

use Spatie\LaravelData\Dto;

/**
 * The skills selected for one context, those left out with their reasons, and a digest that changes when the selected
 * keys, their texts or the context's identity change.
 */
final class SelectedSkills extends Dto
{
    /**
     * @param  list<SkillEntry>  $selected
     * @param  list<ExcludedSkill>  $excluded
     */
    public function __construct(
        public readonly array $selected,
        public readonly array $excluded,
        public readonly string $digest,
    ) {}

    /**
     * @return list<string>
     */
    public function selectedKeys(): array
    {
        return array_map(fn (SkillEntry $skill) => $skill->key->key, $this->selected);
    }
}
