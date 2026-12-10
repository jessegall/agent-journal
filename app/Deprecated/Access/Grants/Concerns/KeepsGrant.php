<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Grants\Concerns;

use App\Deprecated\Access\Grants\Contracts\Grant;
use App\Deprecated\Access\Grants\Contracts\GrantDriver as GrantDriverContract;
use App\Deprecated\Access\Grants\Contracts\KeptGrant;
use App\Deprecated\Access\Grants\Drivers\GrantDriver;

/**
 * Answers whether a kept grant holds through its driver: the record grant driver unless the grant names another. The
 * grant's own revoke() asks the driver whether it has ended before it ends itself.
 *
 * @phpstan-require-implements Grant
 * @phpstan-require-implements KeptGrant
 *
 * @deprecated
 */
trait KeepsGrant
{
    public function isInForce(): bool
    {
        return $this->grantDriver()->isInForce($this);
    }

    protected function grantDriver(): GrantDriverContract
    {
        return new GrantDriver();
    }
}
