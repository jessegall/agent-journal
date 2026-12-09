<?php

declare(strict_types=1);

namespace App\Access\Grants\Concerns;

use App\Access\Grants\Contracts\GrantDriver;
use App\Access\Grants\Contracts\KeptGrant;
use App\Access\Grants\Drivers\RecordGrantDriver;

/**
 * Answers whether a kept grant holds through its driver: the record grant driver unless the grant names another. The
 * grant's own revoke() asks the driver whether it has ended before it ends itself.
 *
 * @phpstan-require-implements KeptGrant
 */
trait KeepsGrant
{
    public function holds(): bool
    {
        return $this->grantDriver()->holds($this);
    }

    protected function grantDriver(): GrantDriver
    {
        return new RecordGrantDriver();
    }
}
