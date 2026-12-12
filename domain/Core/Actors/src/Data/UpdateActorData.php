<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * The name an actor goes by.
 */
final class UpdateActorData extends Data
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
    ) {}
}
