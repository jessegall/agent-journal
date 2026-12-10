<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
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
        return new self(isConnected: false, waitSeconds: $seconds);
    }

    public static function connected(): self
    {
        return new self(isConnected: true, waitSeconds: 0);
    }

    /**
     * The sign-in is unknown, cancelled or ended: the owner starts a new one.
     */
    public static function restart(): self
    {
        return self::ended('Start a new GitHub sign-in.');
    }

    public static function ended(string $error): self
    {
        return new self(isConnected: false, waitSeconds: 0, error: $error);
    }
}
