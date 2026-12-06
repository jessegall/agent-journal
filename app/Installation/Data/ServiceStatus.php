<?php

declare(strict_types=1);

namespace App\Installation\Data;

use Spatie\LaravelData\Data;

final class ServiceStatus extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string|null $role,
        public readonly string $health,
        public readonly string|null $startedAt,
        public readonly int $restarts,
    ) {}
}
