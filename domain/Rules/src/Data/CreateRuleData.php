<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new rule is made with.
 */
final class CreateRuleData extends Data
{
    public function __construct(
        #[Max(2000)]
        public readonly string $text,
    ) {}
}
