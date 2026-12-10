<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Dtos;

use App\Deprecated\Skills\Data\SkillSection;
use Spatie\LaravelData\Dto;

/**
 * One section of a stored skill as a user writes it: a key, a heading and literal Markdown.
 *
 * @deprecated
 */
final class SectionDraft extends Dto
{
    public function __construct(
        public readonly string $key,
        public readonly string $heading,
        public readonly string $markdown,
    ) {}

    public function toSection(): SkillSection
    {
        return SkillSection::text($this->key, $this->heading, $this->markdown);
    }
}
