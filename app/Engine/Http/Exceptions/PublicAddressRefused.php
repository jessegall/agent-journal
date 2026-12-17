<?php

declare(strict_types=1);

namespace App\Engine\Http\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A link the journal will not open, as it does not lead only to the public internet over HTTPS.
 */
final class PublicAddressRefused extends DomainRefusal
{
    /**
     * A link that is not plain HTTPS, holds a login or a port of its own, or leads to an address that is not public.
     */
    public static function notPublic(string $url): self
    {
        return new self('http.not_public', __('core.http.public_address_refused', ['address' => $url]));
    }
}
