<?php

declare(strict_types=1);

namespace Tests\Fixtures\DriverChecks;

use App\Deprecated\Drivers\Claude\ClaudeDriver;
use App\Deprecated\Drivers\Contracts\AgentDriver;

/**
 * Code that asks which driver it runs on, by its label, its key and its class, beside code that only matches two
 * records of the same driver, which is allowed.
 */
final class Greeting
{
    public function forLabel(string $label): string
    {
        return $label === 'Claude Code' ? 'hello' : 'hi';
    }

    public function forKey(string $key): string
    {
        return match ($key) {
            'codex' => 'hi',
            default => 'hello',
        };
    }

    public function forDriver(AgentDriver $driver): string
    {
        return $driver instanceof ClaudeDriver ? 'hello' : 'hi';
    }

    public function isSameDriver(AgentDriver $driver, string $accountDriver): bool
    {
        return $accountDriver === $driver->key()->key;
    }
}
