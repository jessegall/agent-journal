<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Dtos;

/**
 * A range of a shell line, from the offset it starts at up to the offset it ends before.
 */
final readonly class SourceSpan
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    /**
     * The text of the line this span covers.
     */
    public function slice(string $source): string
    {
        return substr($source, $this->start, $this->end - $this->start);
    }

    /**
     * The span from the start of this one to the end of the other.
     */
    public function through(self $other): self
    {
        return new self($this->start, $other->end);
    }
}
