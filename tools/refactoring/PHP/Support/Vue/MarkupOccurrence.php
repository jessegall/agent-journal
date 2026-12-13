<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use Tests\Architecture\Support\VueElement;

/**
 * A piece of markup in one file that stands in other files, or elsewhere in the file, too.
 */
final readonly class MarkupOccurrence
{
    public function __construct(
        public VueFile $file,
        public VueElement $element,
    ) {}

    /**
     * @return string
     */
    public function location(): string
    {
        return "{$this->file->path}:{$this->element->line}";
    }

    /**
     * The code between two positions of the file.
     */
    public function source(int $start, int $end): string
    {
        return substr($this->file->code, $start, $end - $start);
    }

    /**
     * The spaces the line of a position starts with.
     */
    public function indentAt(int $position): string
    {
        $lineStart = strrpos(substr($this->file->code, 0, $position), "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart + 1;

        return str_repeat(' ', strspn($this->file->code, ' ', $lineStart));
    }
}
