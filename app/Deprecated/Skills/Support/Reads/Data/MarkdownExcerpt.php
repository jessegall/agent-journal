<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Support\Reads\Data;

use Spatie\LaravelData\Data;

/**
 * Markdown taken from a file in the owner's resources/skills folder: the whole body, or the subtree under one exact
 * heading path such as ["Failure", "Retry"].
 *
 * @deprecated
 */
final class MarkdownExcerpt extends Data
{
    /**
     * @param  list<string>  $headingPath
     */
    private function __construct(
        public readonly string $file,
        public readonly array $headingPath,
    ) {}

    public static function body(string $file): self
    {
        return new self($file, []);
    }

    /**
     * @param  list<string>  $path
     */
    public static function heading(string $file, array $path): self
    {
        return new self($file, $path);
    }

    public function isWholeBody(): bool
    {
        return $this->headingPath === [];
    }

    /**
     * How the part is named in a refusal: the file, and the heading path when there is one.
     */
    public function selector(): string
    {
        if ($this->isWholeBody()) {
            return $this->file;
        }

        return $this->file.' > '.implode(' > ', $this->headingPath);
    }
}
