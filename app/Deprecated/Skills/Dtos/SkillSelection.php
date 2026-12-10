<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Dtos;

use Spatie\LaravelData\Dto;
use App\Deprecated\Skills\Dtos\SkillEntry;

/**
 * The skills selected for one context, those left out with their reasons, and a digest that changes when the selected
 * keys, their texts or the context's identity change.
 *
 * @deprecated
 */
final class SkillSelection extends Dto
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
