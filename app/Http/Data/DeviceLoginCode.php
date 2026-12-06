<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class DeviceLoginCode extends Data
{
    public function __construct(
        public readonly string $userCode,
        public readonly string $verificationAddress,
        public readonly int $waitSeconds,
    ) {}
}
