<?php

declare(strict_types=1);

namespace Domain\Agents\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What a new agent is made with.
 */
final class CreateAgentData extends Data
{
    public function __construct(
        #[Required, Max(120)]
        public readonly string $name,
        #[Max(64)]
        public readonly string $driver = 'claude.stream-json',
        #[Max(64)]
        public readonly string $model = 'haiku',
        #[Max(26)]
        #[Ulid]
        public readonly string|Optional $accountId = new Optional(),
        #[Max(16)]
        public readonly string|Optional $effort = new Optional(),
        #[Max(26)]
        #[Ulid]
        public readonly string|Optional $projectId = new Optional(),
    ) {}
}
