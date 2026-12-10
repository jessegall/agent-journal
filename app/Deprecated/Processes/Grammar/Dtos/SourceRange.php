<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A span of the source a tree was read from, in bytes: from start up to, not including, end.
 *
 * @deprecated
 */
final class SourceRange extends Dto
{
    public function __construct(
        public readonly int $start,
        public readonly int $end,
    ) {}

    /**
     * The same range moved by a number of bytes, as when a substitution's own positions become the whole line's.
     */
    public function shiftedBy(int $bytes): self
    {
        if ($this->hasZeroLength($bytes)) {
            return $this;
        }

        return new self($this->start + $bytes, $this->end + $bytes);
    }

    public function slice(string $source): string
    {
        return substr($source, $this->start, $this->end - $this->start);
    }

    private function hasZeroLength(int $bytes): bool
    {
        return $bytes === 0;
    }
}
