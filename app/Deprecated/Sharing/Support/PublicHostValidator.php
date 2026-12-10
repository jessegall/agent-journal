<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

/**
 * Whether a host name resolves only to public addresses, so a probe never reaches a private or reserved network.
 *
 * @deprecated
 */
class PublicHostValidator
{
    public function isPublic(string $host): bool
    {
        $addresses = gethostbynamel($host);

        if ($this->hasNoAddresses($addresses)) {
            return false;
        }

        foreach ($addresses as $address) {
            if ($this->isPrivateOrReservedAddress($address)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>|false  $addresses
     *
     * @phpstan-assert-if-false !=false $addresses
     */
    private function hasNoAddresses(array|false $addresses): bool
    {
        return $addresses === false || $addresses === [];
    }

    private function isPrivateOrReservedAddress(string $address): bool
    {
        return filter_var(
            $address,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) === false;
    }
}
