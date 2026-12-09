<?php

declare(strict_types=1);

namespace App\Access\Grants\Drivers;

use App\Access\Grants\Contracts\GrantDriver;
use App\Access\Grants\Contracts\KeptGrant;
use Carbon\CarbonImmutable;

/**
 * The default driver: the grant lives on its own record, and holds once approved until it ended or its expiry passed.
 */
final readonly class RecordGrantDriver implements GrantDriver
{
    public function holds(KeptGrant $grant): bool
    {
        if ($grant->approval()->isEmpty() || $this->hasEnded($grant)) {
            return false;
        }

        return $grant->grantExpiresAt()->filter($this->hasPassed(...))->isEmpty();
    }

    public function hasEnded(KeptGrant $grant): bool
    {
        return $grant->grantEndedAt()->isDefined();
    }

    private function hasPassed(CarbonImmutable $moment): bool
    {
        return ! $moment->isFuture();
    }
}
