<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * An agent's new name.
 */
final class UpdateAgentData extends Data
{
    public function __construct(
        #[Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(64)]
        public readonly string|Optional $model = new Optional(),
        #[Max(16)]
        public readonly string|Optional $effort = new Optional(),
    ) {}
}
