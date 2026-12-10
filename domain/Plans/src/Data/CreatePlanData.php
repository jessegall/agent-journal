<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new plan is made with.
 */
final class CreatePlanData extends Data
{
    public function __construct(
        #[Max(200)]
        public readonly string $title,
        public readonly string $brief,
    ) {}
}
