<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What one refresh did: the generation in use, whether the catalogue was unchanged so the previous one was reused,
 * and why it failed, none when it did not.
 *
 * @deprecated
 */
final class RefreshResult extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $generationId,
        public readonly bool $isReused,
        public readonly string|null $failure = null,
    ) {}
}
