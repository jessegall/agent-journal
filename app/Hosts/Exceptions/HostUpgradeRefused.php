<?php

declare(strict_types=1);

namespace App\Hosts\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A host cannot be upgraded now: it carries out no upgrade, runs the journal's own image, the release is not the one
 * the journal publishes or the one it runs, it cannot be reached, or it runs work or already waits on an upgrade.
 */
final class HostUpgradeRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function forNoUpgrade(string $hostId): self
    {
        return new self("Host {$hostId} carries out no upgrade; it is updated where it runs.");
    }

    public static function forOtherRelease(string $release, string $published): self
    {
        return new self("Release {$release} is not the one the journal publishes now, {$published}.");
    }

    public static function forLiveProcess(string $hostId): self
    {
        return new self("A process still runs on host {$hostId}; it upgrades once every process ended.");
    }

    public static function busy(string $hostId): self
    {
        return new self("Host {$hostId} runs work or already waits on an upgrade; it is upgraded once it is idle.");
    }

    public static function alreadyAwaited(string $hostId): self
    {
        return new self("Host {$hostId} waits on its upgrade; no process opens on it until the upgrade settles.");
    }

    public static function forContained(string $hostId): self
    {
        return new self("Host {$hostId} runs the journal's own image; it is updated with the journal.");
    }

    public static function forUnknownRelease(string $hostId): self
    {
        return new self("Host {$hostId} has not reported its release yet.");
    }

    public static function forCurrentRelease(string $hostId, string $release): self
    {
        return new self("Host {$hostId} already runs release {$release}.");
    }

    public static function forUnreachable(string $hostId): self
    {
        return new self("Host {$hostId} fails to reach the journal, so it cannot take an upgrade now.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }

    protected function status(): int
    {
        return 409;
    }
}
