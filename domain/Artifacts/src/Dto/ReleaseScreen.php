<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

/**
 * One frozen file of a public copy: what it is called, the size of its frame and the bytes it holds.
 */
final readonly class ReleaseScreen
{
    public function __construct(
        public int $position,
        public string $caption,
        public int $width,
        public int $height,
        public int $length,
        public string $digest,
    ) {}
}
