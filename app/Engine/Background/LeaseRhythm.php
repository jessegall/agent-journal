<?php

declare(strict_types=1);

namespace App\Engine\Background;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Updates\Enums\HoldStatus;
use App\Engine\Updates\RedisProbe;
use App\Engine\Updates\UpdateHold;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Foundation\Application;

/**
 * How long a lease of a public address runs and when it may not be renewed.
 */
final readonly class LeaseRhythm
{
    /**
     * How long, in seconds, a lease runs.
     */
    private const int LEASE_SECONDS = 60;

    /**
     * How many seconds go between two renewals.
     */
    public const int RENEW_SECONDS = 20;

    /**
     * How soon to look again while there is nothing to lease.
     */
    public const int RETRY_SECONDS = 5;

    public function __construct(
        private RedisProbe $redis,
        private UpdateHold $hold,
        private Application $app,
    ) {}

    /**
     * Whether an update holds the journal, or Redis is gone.
     */
    public function isHeld(): bool
    {
        return $this->redis->status()->isNot(HoldStatus::Open)
            || $this->app->maintenanceMode()->active()
            || $this->hold->isHandedOver();
    }

    /**
     * How long a lease of an address that needs no tunnel runs.
     */
    public function fullSeconds(): int
    {
        return self::LEASE_SECONDS;
    }

    /**
     * How long a lease of a tunnel's address runs: never past a minute after the tunnel was last seen.
     *
     * @param  Option<CarbonInterface>  $seenAt
     * @return int
     */
    public function secondsSince(Option $seenAt = new None()): int
    {
        return $seenAt->map($this->secondsLeftSince(...))->getOrElse(0);
    }

    /**
     * How many seconds are left of a lease from that sighting.
     */
    private function secondsLeftSince(CarbonInterface $seenAt): int
    {
        $left = (int) CarbonImmutable::now()->diffInSeconds($seenAt->addSeconds(self::LEASE_SECONDS));

        return min(self::LEASE_SECONDS, max(0, $left));
    }
}
