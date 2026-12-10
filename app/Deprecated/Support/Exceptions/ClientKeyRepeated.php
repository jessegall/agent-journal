<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Exceptions;

use App\Deprecated\Http\Navigation\Exceptions\ClientDeclarationError;

/**
 * Two declarations that share a key, or whose browser prop names come out the same.
 *
 * @deprecated
 */
final class ClientKeyRepeated extends ClientDeclarationError
{
    public static function inDomain(string $owner, string $type, string $key): self
    {
        return new self("{$owner} declares the {$type} key '{$key}' twice.");
    }
}
