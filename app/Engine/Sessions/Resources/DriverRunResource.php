<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use Spatie\LaravelData\Data;

/**
 * A driver run as it is sent out.
 */
final class DriverRunResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $subject,
    ) {}
}
