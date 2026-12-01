<?php

declare(strict_types=1);

namespace App\Docker\Values;

/**
 * A file or folder of the daemon's machine bound into a container, at the path the container sees it, read-only or
 * writable.
 */
final readonly class Mount
{
    public function __construct(
        public string $source,
        public string $target,
        public bool $isReadOnly,
    ) {}

    /**
     * The bind as the Engine API takes it: source, target and its mode.
     */
    public function bind(): string
    {
        return "{$this->source}:{$this->target}:".($this->isReadOnly ? 'ro' : 'rw');
    }
}
