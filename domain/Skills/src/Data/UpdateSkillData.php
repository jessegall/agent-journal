<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a skill: each part left out stays as it is.
 */
final class UpdateSkillData extends Data
{
    public function __construct(
        #[Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(400)]
        public readonly string|Optional $description = new Optional(),
        public readonly string|Optional $body = new Optional(),
    ) {}
}
