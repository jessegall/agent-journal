<?php

declare(strict_types=1);

namespace Domain\Agents\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

/**
 * An agent's new name.
 */
final class UpdateAgentData extends Data
{
    public function __construct(
        #[Required, Max(120)]
        public readonly string $name,
    ) {}
}
