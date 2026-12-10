<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new phase is made with: its title and what is true when it is done.
 */
final class CreatePhaseData extends Data
{
    public function __construct(
        #[Max(200)]
        public readonly string $title,
        public readonly string $goal,
    ) {}
}
