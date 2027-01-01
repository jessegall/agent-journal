<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a guest link cannot be made.
 */
final class GuestLinkRefused extends DomainRefusal
{
    /**
     * The chat takes no guest, or not from this person.
     */
    public static function closed(): self
    {
        return new self('guest_link.closed', __('journal-links.guest.refused.closed'));
    }

    /**
     * Every place is taken.
     */
    public static function full(): self
    {
        return new self('guest_link.full', __('journal-links.guest.refused.full'));
    }

    /**
     * The journal has no address a guest can reach.
     */
    public static function noAddress(): self
    {
        return new self('guest_link.no_address', __('journal-links.guest.refused.address'));
    }
}
