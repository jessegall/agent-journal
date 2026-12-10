<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Grants\Contracts;

use App\Deprecated\Access\Grants\Contracts\KeptGrant;
/**
 * How a grant is kept: whether it still holds and whether it has ended. A grant names its driver, so a grant kept
 * elsewhere than on its own record brings a driver of its own.
 *
 * @deprecated
 */
interface GrantDriver
{
    public function isInForce(KeptGrant $grant): bool;

    /**
     * Whether the grant was revoked or ended by itself, so a revoke changes nothing.
     */
    public function hasEnded(KeptGrant $grant): bool;
}
