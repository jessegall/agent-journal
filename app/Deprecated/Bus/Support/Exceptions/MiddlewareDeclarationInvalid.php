<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Support\Exceptions;

use RuntimeException;

/**
 * @deprecated
 */
final class MiddlewareDeclarationInvalid extends RuntimeException
{
    public static function for(string $middleware, string $problem): self
    {
        return new self("The middleware {$middleware} is not valid: {$problem}.");
    }
}
