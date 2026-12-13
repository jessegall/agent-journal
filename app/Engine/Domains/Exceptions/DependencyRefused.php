<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use LogicException;

/**
 * A domain names its dependencies in a way that says nothing.
 */
final class DependencyRefused extends LogicException
{
    /**
     * Fails for a domain that stands twice in one declaration.
     */
    public static function namedTwice(string $domain): self
    {
        return new self("{$domain} is named twice. Name it once, as required or as optional.");
    }

    /**
     * Fails for a domain that has something extra for itself.
     */
    public static function namesItself(string $domain): self
    {
        return new self("{$domain} names itself as an optional domain. Take it out.");
    }
}
