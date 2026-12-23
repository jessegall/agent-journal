<?php

declare(strict_types=1);

namespace Domain\Profiles\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a request for addresses cannot be decided.
 */
final class AddressRequestRefused extends DomainRefusal
{
    /**
     * The refusal for a request a user decided already.
     */
    public static function decided(): self
    {
        return new self('address_request.decided', __('profiles.address_request.refused.decided'));
    }

    /**
     * The refusal for anyone but a user who manages the profile.
     */
    public static function ofOwner(): self
    {
        return new self('address_request.of_owner', __('profiles.address_request.refused.of_owner'));
    }
}
