<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class SessionProjectVersion extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $recordId,
        #[Ulid]
        public readonly string $sessionId,
        #[Ulid]
        public readonly string $projectId,
        public readonly int $revision,
    ) {}
}
