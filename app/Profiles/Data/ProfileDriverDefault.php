<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ProfileDriverDefault extends Data
{
    public function __construct(
        public readonly string $driver,
        public readonly string|null $model,
        public readonly string|null $effort,
    ) {}
}
