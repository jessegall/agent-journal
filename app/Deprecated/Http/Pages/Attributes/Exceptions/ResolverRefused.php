<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Attributes\Exceptions;

use LogicException;

/**
 * A page property asks its resolver for something the resolver does not give.
 *
 * @deprecated
 */
final class ResolverRefused extends LogicException
{
    public static function notScrolled(string $resolver): self
    {
        return new self(sprintf('%s does not implement ScrollPages, so it cannot fill a scroll prop.', $resolver));
    }
}
