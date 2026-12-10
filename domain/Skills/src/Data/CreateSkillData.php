<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new skill is made with.
 */
final class CreateSkillData extends Data
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(400)]
        public readonly string $description,
        public readonly string $body,
        public readonly bool $isRequired = false,
    ) {}
}
