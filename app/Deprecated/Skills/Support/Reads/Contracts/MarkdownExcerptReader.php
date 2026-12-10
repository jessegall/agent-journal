<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Support\Reads\Contracts;

use App\Deprecated\Skills\Data\SkillSection;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Skills\Exceptions\SkillSourceInvalid;
use App\Deprecated\Skills\Support\Reads\Data\MarkdownExcerpt;

/**
 * The Markdown of a skill's source files, read from its owner's resources/skills folder.
 *
 * @deprecated
 */
interface MarkdownExcerptReader
{
    /**
     * The part's Markdown: the whole body without its front matter, or the subtree under its heading path without
     * that heading.
     *
     * @throws SkillSourceInvalid
     */
    public function read(MarkdownExcerpt $piece, SkillOwner $owner): string;

    /**
     * The sections of a skill file: the text under its # title as the purpose, then one section per ## heading.
     *
     * @return list<SkillSection>
     *
     * @throws SkillSourceInvalid
     */
    public function sectionsOf(string $file, SkillOwner $owner, string $name): array;
}
