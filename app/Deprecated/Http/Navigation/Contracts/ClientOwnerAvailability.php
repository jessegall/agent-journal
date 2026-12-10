<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

use App\Deprecated\Http\Navigation\Declarations\DomainClient;

/**
 * What other Core areas use of the Web area's ClientOwnerAvailability.
 *
 * @deprecated
 */
interface ClientOwnerAvailability
{
    /**
     * Whether the domain that owns the screens is switched on, so its pages show.
     */
    public function isAvailable(DomainClient $owner): bool;
}
