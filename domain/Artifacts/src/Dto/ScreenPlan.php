<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

/**
 * A screen a new version has: how it is named and sized, and the digest of all it is made of.
 */
final readonly class ScreenPlan
{
    public function __construct(
        public string $name,
        public string $title,
        public int $width,
        public int $height,
        public int $position,
        public string $sourceDigest,
    ) {}
}
