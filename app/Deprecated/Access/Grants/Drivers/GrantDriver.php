<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Grants\Drivers;

use App\Deprecated\Access\Grants\Contracts\GrantDriver as GrantDriverContract;
use App\Deprecated\Access\Grants\Contracts\KeptGrant;
use Carbon\CarbonImmutable;

/**
 * The default driver: the grant lives on its own record, and holds once approved until it ended or its expiry passed.
 *
 * @deprecated
 */
final readonly class GrantDriver implements GrantDriverContract
{
    public function isInForce(KeptGrant $grant): bool
    {
        if ($grant->approval()->isEmpty()) {
            return false;
        }

        if ($this->hasEnded($grant)) {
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
