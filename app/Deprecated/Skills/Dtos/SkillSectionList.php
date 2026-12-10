<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Dtos;

use App\Deprecated\Skills\Data\SkillSection;
use App\Deprecated\Skills\Exceptions\SkillSourceInvalid;
use App\Deprecated\Skills\Support\Reads\Contracts\MarkdownExcerptReader;
use Spatie\LaravelData\Dto;
use App\Deprecated\Skills\Dtos\SkillOwner;

/**
 * The sections of a skill: either listed by hand, or read from the headings of one file in the owner's skills folder.
 *
 * @deprecated
 */
final class SkillSectionList extends Dto
{
    /**
     * @param  list<SkillSection>|string  $source  the listed sections, or the file they are read from
     */
    private function __construct(public readonly array|string $source) {}

    public static function fromFile(string $file): self
    {
        return new self($file);
    }

    public static function listed(SkillSection ...$sections): self
    {
        return new self(array_values($sections));
    }

    /**
     * The sections in order: as listed, or as the skill's file gives them under the skill's name.
     *
     * @return list<SkillSection>
     *
     * @throws SkillSourceInvalid
     */
    public function resolve(MarkdownExcerptReader $pieces, SkillOwner $owner, string $name): array
    {
        if ($this->isSourceText()) {
            return $pieces->sectionsOf($this->source, $owner, $name);
        }

        return $this->source;
    }

    /** @phpstan-assert-if-true string $this->source */
    private function isSourceText(): bool
    {
        return is_string($this->source);
    }
}
