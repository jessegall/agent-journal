<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to something the journal ships is refused.
 */
final class ShippedRefused extends DomainRefusal
{
    /**
     * Refuses anyone but a user to change, reset or delete what the journal ships.
     */
    public static function userOnly(string $name): self
    {
        return new self(
            'shipped.user_only',
            __('core.shipped.user_only', ['name' => $name]),
            nextStep: __('prompts.shipped.propose'),
        );
    }

    /**
     * Refuses to reset what this version no longer ships.
     */
    public static function notShipped(string $name): self
    {
        return new self('shipped.not_shipped', __('core.shipped.not_shipped', ['name' => $name]));
    }

    /**
     * Refuses to delete what the journal cannot work without.
     */
    public static function essential(string $name): self
    {
        return new self('shipped.essential', __('core.shipped.essential', ['name' => $name]));
    }
}
