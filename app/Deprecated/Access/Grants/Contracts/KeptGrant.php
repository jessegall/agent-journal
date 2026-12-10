<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Grants\Contracts;

use Carbon\CarbonImmutable;
use PhpOption\Option;
use App\Deprecated\Access\Grants\Contracts\Grant;

/**
 * A grant whose record keeps when it ends by itself and when it ended, for its driver to read.
 *
 * @deprecated
 */
interface KeptGrant extends Grant
{
    /**
     * When the grant ends by itself; none when it holds until it is revoked.
     *
     * @return Option<CarbonImmutable>
     */
    public function grantExpiresAt(): Option;

    /**
     * When the grant ended; none while it has not.
     *
     * @return Option<CarbonImmutable>
     */
    public function grantEndedAt(): Option;
}
