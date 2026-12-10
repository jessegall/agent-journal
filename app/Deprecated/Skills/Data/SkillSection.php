<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data;

use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Skills\Support\Reads\Contracts\MarkdownExcerptReader;
use App\Deprecated\Skills\Support\Reads\Data\MarkdownExcerpt;
use Spatie\LaravelData\Data;

/**
 * One section of a skill: a stable key, its heading, and its Markdown written inline or taken from a Markdown part.
 *
 * @deprecated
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
        if ($this->isContentText()) {
            return $this->content;
        }

        return $this->content->selector();
    }

    /**
     * The section's Markdown: as written, or read from its part in the owner's folder.
     */
    public function body(MarkdownExcerptReader $pieces, SkillOwner $owner): string
    {
        if ($this->isMarkdownExcerpt()) {
            return $pieces->read($this->content, $owner);
        }

        return $this->content;
    }

    /** @phpstan-assert-if-true string $this->content */
    private function isContentText(): bool
    {
        return is_string($this->content);
    }

    /** @phpstan-assert-if-true MarkdownExcerpt $this->content */
    private function isMarkdownExcerpt(): bool
    {
        return $this->content instanceof MarkdownExcerpt;
    }
}
