<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Exceptions;

use App\Deprecated\Http\Navigation\Exceptions\ClientDeclarationError;
/**
 * A class a declaration names to read, check, count or run an action that is not of the type the declaration needs.
 *
 * @deprecated
 */
final class ClientResolverInvalid extends ClientDeclarationError
{
    public static function notA(string $declaration, string $className, string $interface): self
    {
        return new self("{$declaration} names {$className}, which does not implement {$interface}.");
    }

    public static function manyRequests(string $declaration, string $resolver): self
    {
        return new self(
            sprintf(
                '%s names the resolver %s, whose constructor takes more than one form request; a resolver reads one request.',
                $declaration,
                $resolver,
            ),
        );
    }
}
