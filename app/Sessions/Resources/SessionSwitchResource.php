<?php

declare(strict_types=1);

namespace App\Sessions\Resources;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

/**
 * A session's requested successor after the previous driver stops.
 */
final class SessionSwitchResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $sessionId,
        #[Ulid]
        public readonly string $accountId,
        public readonly string $driver,
        public readonly string $model,
        public readonly string $effort,
    ) {}
}
