<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class DeviceLoginStatus extends Data
{
    public function __construct(
        public readonly bool $isConnected,
        public readonly int $waitSeconds,
        public readonly string|null $error = null,
    ) {}

    public static function waiting(int $seconds): self
    {
        return self::from(['isConnected' => false, 'waitSeconds' => $seconds, 'error' => null]);
    }
}
