<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use Domain\Artifacts\Models\ArtifactScreen;

/**
 * One file of a public copy before it is made: the screen it is made of, its caption and its size.
 */
final readonly class ReleaseFrame
{
    public function __construct(
        public ArtifactScreen $screen,
        public string $caption,
        public int $width,
        public int $height,
    ) {}
}
