<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * An opaque reference to one stop attempt, the only way another area names it: it carries no session field.
 */
final class StopCheckReference extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $attemptId,
    ) {}
}
