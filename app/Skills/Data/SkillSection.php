<?php

declare(strict_types=1);

namespace App\Skills\Data;

use App\Skills\Dtos\SkillOwner;
use App\Skills\Support\Reads\Contracts\MarkdownExcerptReader;
use App\Skills\Support\Reads\Data\MarkdownExcerpt;
use Spatie\LaravelData\Data;

/**
 * One section of a skill: a stable key, its heading, and its Markdown written inline or taken from a Markdown part.
 */
final class SkillSection extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $heading,
        public readonly string|MarkdownExcerpt $content,
    ) {}

    public static function text(string $key, string $heading, string $markdown): self
    {
        return new self($key, $heading, $markdown);
    }

    public static function markdown(string $key, string $heading, MarkdownExcerpt $piece): self
    {
        return new self($key, $heading, $piece);
    }

    /**
     * The section as stored: its inline Markdown, or the reference of the part it is taken from.
     */
    public function storedText(): string
    {
        if (is_string($this->content)) {
            return $this->content;
        }

        return $this->content->selector();
    }

    /**
     * The section's Markdown: as written, or read from its part in the owner's folder.
     */
    public function body(MarkdownExcerptReader $pieces, SkillOwner $owner): string
    {
        if ($this->content instanceof MarkdownExcerpt) {
            return $pieces->read($this->content, $owner);
        }

        return $this->content;
    }
}
