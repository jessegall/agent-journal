<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

/**
 * One file of a zip that may be read: where it stands in the zip, its name, and the size and sum the zip gives.
 */
final readonly class ZipEntry
{
    public function __construct(public int $index, public string $name, public int $size, public int $sum) {}

    /**
     * The same entry under another name.
     */
    public function named(string $name): self
    {
        return new self($this->index, $name, $this->size, $this->sum);
    }
}
