<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Agents\Drivers\Enums\DriverType;
use App\Bus\Contracts\CommandRefusal;
use App\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * A runtime asked on a host that is not enrolled or was revoked; nothing falls back to another host.
 */
final class HostUnavailable extends RuntimeException implements CommandRefusal
{
    /**
     * @use ThrowsLater<HostUnavailable>
     */
    use ThrowsLater;

    public static function forHost(string $hostId): self
    {
        return new self("The host {$hostId} is not available to run agents.");
    }

    public static function forStart(string $driver, DriverType $driverType): self
    {
        return new self(
            "No connected host runs {$driver} as a {$driverType->value} start. "
            .'Connect a host that runs it, then start again.',
        );
    }

    public static function forImports(): self
    {
        return new self('This journal has no host that keeps projects loaded from Git: enroll its agent host first.');
    }

    public static function withoutStartFolder(string $hostId): self
    {
        return new self("The host {$hostId} has no folder it may start agents in.");
    }
}
