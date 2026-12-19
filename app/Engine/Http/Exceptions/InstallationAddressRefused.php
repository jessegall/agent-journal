<?php

declare(strict_types=1);

namespace App\Engine\Http\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * The journal's own address cannot carry a link that leaves the journal.
 */
final class InstallationAddressRefused extends DomainRefusal
{
    /**
     * An address that is more than a scheme, a host and a port, or plain HTTP to another machine.
     */
    public static function notAnOrigin(string $address): self
    {
        return new self('http.installation_address', __('core.http.installation_address_refused', [
            'address' => $address,
        ]));
    }
}
