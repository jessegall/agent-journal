<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Dtos;

use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ServiceStatus extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly string|null $role,
        public readonly string $health,
        public readonly string|null $startedAt,
        public readonly int $restarts,
    ) {}
}
