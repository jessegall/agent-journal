<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Data;

use Spatie\LaravelData\Data;

/**
 * Where a kept driver took a turn: the container of the generation and the generation itself.
 *
 * @deprecated
 */
final class KeptSubmission extends Data
{
    public function __construct(
        public readonly string $containerId,
        public readonly string $generation,
    ) {}
}
