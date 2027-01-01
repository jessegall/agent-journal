<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a record cannot be made into the page a reader gets. It says only what the person can do next.
 */
final class SharedPageRefused extends DomainRefusal
{
    /**
     * The refusal while the journal has no public address.
     */
    public static function noAddress(): self
    {
        return new self('shared_page.no_address', __('core.share.refused.no_address'));
    }

    /**
     * The refusal for anyone who may not share the record.
     */
    public static function notAllowed(): self
    {
        return new self('shared_page.not_allowed', __('core.share.refused.not_allowed'));
    }

    /**
     * The refusal while public links are off.
     */
    public static function off(): self
    {
        return new self('shared_page.off', __('core.share.refused.off'));
    }

    /**
     * The refusal for a record that changed while its page was made.
     */
    public static function changed(): self
    {
        return new self('shared_page.changed', __('core.share.refused.changed'));
    }

    /**
     * The refusal of a new link while the journal has its most open.
     */
    public static function tooMany(): self
    {
        return new self('shared_page.too_many', __('core.share.refused.too_many'));
    }

    /**
     * The refusal of an update for a link whose key cannot be opened again.
     */
    public static function keyLost(): self
    {
        return new self('shared_page.key_lost', __('core.share.refused.key_lost'));
    }

    /**
     * The refusal for a page over the most bytes a shared file holds.
     */
    public static function tooLarge(): self
    {
        return new self('shared_page.too_large', __('core.share.refused.too_large'));
    }

    /**
     * The refusal for a page that holds something a reader must never get.
     */
    public static function unsafe(): self
    {
        return new self('shared_page.unsafe', __('core.share.refused.unsafe'));
    }
}
