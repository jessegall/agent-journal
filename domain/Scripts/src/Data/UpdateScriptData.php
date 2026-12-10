<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a script: each part left out stays as it is.
 */
final class UpdateScriptData extends Data
{
    public function __construct(
        #[Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(20000)]
        public readonly string|Optional $source = new Optional(),
    ) {}
}
