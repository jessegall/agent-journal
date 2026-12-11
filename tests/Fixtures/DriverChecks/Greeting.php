<?php

declare(strict_types=1);

namespace Tests\Fixtures\DriverChecks;

use App\Drivers\Claude\Hooks as ClaudeHooks;
use App\Engine\Drivers\Contracts\ProviderHooks;

/**
 * Code that asks which driver it runs on, by its key, its provider word and its class, beside code that only matches two
 * records of the same driver, which is allowed.
 */
final class Greeting
{
    public function forDriverKey(string $key): string
    {
        return $key === 'claude.stream-json' ? 'hello' : 'hi';
    }

    public function forKey(string $key): string
    {
        return match ($key) {
            'codex' => 'hi',
            default => 'hello',
        };
    }

    public function forDriver(ProviderHooks $hooks): string
    {
        return $hooks instanceof ClaudeHooks ? 'hello' : 'hi';
    }

    public function isSameDriver(string $accountDriver, string $otherDriver): bool
    {
        return $accountDriver === $otherDriver;
    }
}
