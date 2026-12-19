<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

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
        return new self('integrations.installation_address', __('integrations.installation_address_refused', [
            'address' => $address,
        ]));
    }
}
