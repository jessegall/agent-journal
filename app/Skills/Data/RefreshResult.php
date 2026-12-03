<?php

declare(strict_types=1);

namespace App\Skills\Data;

use Spatie\LaravelData\Data;

/**
 * What one refresh did: the generation in use, whether the catalogue was unchanged so the previous one was reused,
 * and why it failed, none when it did not.
 */
final class RefreshResult extends Data
{
    public function __construct(
        public readonly string $generationId,
        public readonly bool $isReused,
        public readonly string|null $failure,
    ) {}
}
