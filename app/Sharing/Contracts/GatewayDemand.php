<?php

declare(strict_types=1);

namespace App\Sharing\Contracts;

/**
 * One kind of use that keeps a gateway configuration's endpoint open: live shares, or an integration attempt waiting
 * for its provider's return. A gateway closes once no demand of any kind needs it.
 */
interface GatewayDemand
{
    /**
     * Whether this kind of use still needs the configuration's endpoint open now.
     */
    public function needs(string $configurationId): bool;
}
