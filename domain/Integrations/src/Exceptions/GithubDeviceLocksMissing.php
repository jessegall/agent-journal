<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use LogicException;

/**
 * The cache store that keeps GitHub sign-ins cannot lock, so two due exchanges could both connect the account.
 *
 * @deprecated
 */
final class GithubDeviceLocksMissing extends LogicException
{
    public static function for(string $store): self
    {
        return new self("GitHub sign-ins are kept in the cache, and the cache store {$store} cannot lock them.");
    }
}
