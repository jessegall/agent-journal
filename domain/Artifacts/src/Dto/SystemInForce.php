<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use Domain\Artifacts\Enums\SystemSource;
use Domain\Artifacts\Models\Artifact;

/**
 * The design system that counts for one actor: the version in use, whether its rules do, and why it is that one.
 */
final readonly class SystemInForce
{
    public function __construct(
        public Artifact $system,
        public int $version,
        public bool $withRules,
        public SystemSource $source,
        public bool $isNextInRow = false,
    ) {}
}
