<?php

declare(strict_types=1);

namespace App\Skills\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A skill rendered to the exact Markdown a driver reads, with the sha256 digest of those bytes.
 *
 * @deprecated
 */
final class RenderedSkill extends Dto
{
    public function __construct(
        public readonly SkillKey $key,
        public readonly string $markdown,
        public readonly string $digest,
    ) {}
}
