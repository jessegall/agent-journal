<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Deprecated\Drivers\DriverKey;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ProfileDriverDefault extends Data
{
    public function __construct(
        public readonly DriverKey $driver,
        public readonly string|null $model = null,
        public readonly string|null $effort = null,
    ) {}
}
