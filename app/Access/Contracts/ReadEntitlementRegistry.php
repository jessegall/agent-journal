<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Access\Dtos\ReadEntitlement;

/**
 * Every read's entitlement, declared once at boot by the module that owns the read.
 */
interface ReadEntitlementRegistry
{
    /**
     * Adds a named entitlement that read rules may require.
     */
    public function declare(string $name, ReadEntitlement $entitlement): void;

    /**
     * The read's entitlement; a read nobody declared keeps only its own resolver's checks.
     */
    public function of(string $name): ReadEntitlement;
}
